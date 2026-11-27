<?php

namespace App\Services\Accounts;

use App\Models\ApprovalRequest;
use App\Models\FeePayment;
use App\Models\Refund;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RefundService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
        private SettingsService $settings,
    ) {}

    /**
     * @param  array{fee_payment_id:int, amount:float|int|string, reason:string, type?:string, requires_dual_approval?:bool}  $data
     */
    public function request(array $data, User $actor): ApprovalRequest
    {
        $payment = FeePayment::query()->findOrFail($data['fee_payment_id']);
        if (! $payment->isPosted()) {
            throw new RuntimeException('Only posted payments can be refunded.');
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0 || $amount > (float) $payment->amount) {
            throw new RuntimeException('Refund amount is invalid.');
        }

        $type = $data['type'] ?? Refund::TYPE_EXCESS;
        if (! in_array($type, [
            Refund::TYPE_EXCESS,
            Refund::TYPE_DUPLICATE,
            Refund::TYPE_ADMISSION_CANCEL,
            Refund::TYPE_WITHDRAWAL,
            Refund::TYPE_OTHER,
        ], true)) {
            throw new RuntimeException('Invalid refund type.');
        }

        $openExists = Refund::query()
            ->where('fee_payment_id', $payment->id)
            ->whereNotIn('status', [
                Refund::STATUS_EXECUTED,
                Refund::STATUS_REJECTED,
                Refund::STATUS_CANCELLED,
            ])
            ->exists();

        if ($openExists) {
            throw new RuntimeException('An open refund already exists for this payment.');
        }

        $threshold = (float) $this->settings->get('finance', 'dual_approval_threshold', 10000);
        $requiresDual = (bool) ($data['requires_dual_approval'] ?? false) || $amount >= $threshold;

        return DB::transaction(function () use ($data, $actor, $payment, $amount, $type, $requiresDual): ApprovalRequest {
            $refund = Refund::query()->create([
                'fee_payment_id' => $payment->id,
                'student_id' => $payment->student_id,
                'academic_session_id' => $payment->academic_session_id,
                'type' => $type,
                'amount' => $amount,
                'status' => Refund::STATUS_PENDING,
                'reason' => $data['reason'],
                'requested_by' => $actor->id,
            ]);

            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_REFUND,
                'Refund payment #'.$payment->id,
                $actor,
                $refund,
                $amount,
                $requiresDual,
                [
                    'refund_id' => $refund->id,
                    'fee_payment_id' => $payment->id,
                    'amount' => $amount,
                    'reason' => $data['reason'],
                    'type' => $type,
                    'original_payment_amount' => (float) $payment->amount,
                    'original_payment_status' => $payment->status,
                ],
                ApprovalRequest::STATUS_PENDING_APPROVAL,
            );

            $refund->approval_request_id = $approval->id;
            $refund->save();

            $this->auditLogger->log('accounts', 'refund.request', $refund, null, [
                'amount' => $amount,
                'fee_payment_id' => $payment->id,
            ], $data['reason'], $approval->reference());

            return $approval;
        });
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertRefund($approval);

        if ((int) $approval->created_by === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }

        if (! $actor->isManagement() && ! $actor->hasPermission('fees.refund.approve')) {
            throw new RuntimeException('Not allowed to approve refunds.');
        }

        return DB::transaction(function () use ($approval, $actor, $note): ApprovalRequest {
            $result = $this->approvals->approve($approval, $actor, $note, true);

            $refund = $this->resolveRefund($result);
            if ($refund && $result->status === ApprovalRequest::STATUS_PENDING_EXECUTION) {
                $refund->status = Refund::STATUS_PENDING_EXECUTION;
                $refund->save();
            }

            return $result;
        });
    }

    public function execute(ApprovalRequest $approval, User $actor, string $reference, ?string $note = null): ApprovalRequest
    {
        $this->assertRefund($approval);

        if ($approval->isExecuted()) {
            throw new RuntimeException('Approved refund cannot execute twice.');
        }

        if (! $actor->hasPermission('fees.refund.execute') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to execute refunds.');
        }

        return DB::transaction(function () use ($approval, $actor, $reference, $note): ApprovalRequest {
            $refund = $this->resolveRefund($approval);

            return $this->approvals->execute($approval, $actor, $note ?? $reference, function (ApprovalRequest $request) use ($reference, $actor, $refund): void {
                $payment = FeePayment::query()->findOrFail((int) $request->payload['fee_payment_id']);
                $payload = $request->payload;
                $payload['executed_reference'] = $reference;
                $payload['executed_by'] = $actor->id;
                $payload['payment_preserved'] = true;
                $payload['original_payment_id'] = $payment->id;
                $request->payload = $payload;
                $request->save();

                $receiptNo = $this->nextRefundReceiptNo();

                if ($refund) {
                    $refund->status = Refund::STATUS_EXECUTED;
                    $refund->execution_reference = $reference;
                    $refund->refund_receipt_no = $receiptNo;
                    $refund->executed_by = $actor->id;
                    $refund->executed_at = now();
                    $refund->save();
                }

                $payment->notes = trim(($payment->notes ? $payment->notes.' | ' : '').'Refund executed ref '.$reference);
                $payment->save();

                $this->auditLogger->log('fees', 'refund.execute', $payment, null, [
                    'refund_amount' => $request->amount,
                    'reference' => $reference,
                    'refund_receipt_no' => $receiptNo,
                    'original_amount' => $payment->amount,
                ], null, $request->reference());
            });
        });
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertRefund($approval);
        $result = $this->approvals->reject($approval, $actor, $note);
        $refund = $this->resolveRefund($result);
        if ($refund) {
            $refund->status = Refund::STATUS_REJECTED;
            $refund->save();
        }

        return $result;
    }

    private function nextRefundReceiptNo(): string
    {
        $short = $this->settings->get('identity', 'short_name', 'MAPMV') ?: 'MAPMV';
        $year = now('Asia/Kolkata')->format('Y');
        $count = Refund::query()->whereNotNull('refund_receipt_no')->count() + 1;

        return sprintf('RFD/%s-%s/%05d', $short, $year, $count);
    }

    private function resolveRefund(ApprovalRequest $approval): ?Refund
    {
        $id = (int) ($approval->payload['refund_id'] ?? 0);
        if ($id > 0) {
            return Refund::query()->find($id);
        }

        if ($approval->subject_type === Refund::class && $approval->subject_id) {
            return Refund::query()->find($approval->subject_id);
        }

        return Refund::query()->where('approval_request_id', $approval->id)->first();
    }

    private function assertRefund(ApprovalRequest $approval): void
    {
        if ($approval->type !== ApprovalRequest::TYPE_REFUND) {
            throw new RuntimeException('Not a refund request.');
        }
    }
}
