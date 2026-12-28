<?php

namespace App\Services\Accounts;

use App\Models\ApprovalRequest;
use App\Models\Reimbursement;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\NumberSequence;
use App\Services\PublicUploadService;
use App\Services\SettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReimbursementService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
        private PublicUploadService $uploads,
        private SettingsService $settings,
    ) {}

    /**
     * @param  array{title:string, amount:float|int|string, expense_date:string, category?:string, bill_no?:string|null, notes?:string|null, requires_dual_approval?:bool}  $data
     */
    public function request(array $data, User $actor, ?UploadedFile $bill = null): Reimbursement
    {
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new RuntimeException('Amount must be greater than zero.');
        }

        $billNo = isset($data['bill_no']) ? trim((string) $data['bill_no']) : null;
        if ($billNo !== null && $billNo !== '') {
            $duplicate = Reimbursement::query()
                ->where('claimant_id', $actor->id)
                ->where('bill_no', $billNo)
                ->whereNotIn('status', [Reimbursement::STATUS_REJECTED])
                ->exists();
            if ($duplicate) {
                throw new RuntimeException('A reimbursement with this bill number already exists.');
            }
        }

        $threshold = (float) $this->settings->get('finance', 'dual_approval_threshold', 10000);
        $requiresDual = (bool) ($data['requires_dual_approval'] ?? false) || $amount >= $threshold;

        $approvalStart = $actor->hasRole('principal')
            ? ApprovalRequest::STATUS_PENDING_APPROVAL
            : ApprovalRequest::STATUS_PENDING_RECOMMEND;

        $reimbStatus = $actor->hasRole('principal')
            ? Reimbursement::STATUS_PENDING_APPROVAL
            : Reimbursement::STATUS_PENDING;

        return DB::transaction(function () use ($data, $actor, $amount, $billNo, $bill, $requiresDual, $approvalStart, $reimbStatus): Reimbursement {
            $billPath = $bill ? $this->uploads->store($bill, 'reimbursements') : null;

            $reimbursement = Reimbursement::query()->create([
                'claimant_id' => $actor->id,
                'category' => $data['category'] ?? 'travel',
                'title' => $data['title'],
                'amount' => $amount,
                'expense_date' => $data['expense_date'],
                'bill_no' => $billNo ?: null,
                'bill_path' => $billPath,
                'status' => $reimbStatus,
                'notes' => $data['notes'] ?? null,
            ]);

            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_REIMBURSEMENT,
                'Reimbursement: '.$data['title'],
                $actor,
                $reimbursement,
                $amount,
                $requiresDual,
                ['reimbursement_id' => $reimbursement->id],
                $approvalStart,
            );

            $reimbursement->approval_request_id = $approval->id;
            $reimbursement->save();

            $this->auditLogger->log('accounts', 'reimbursement.request', $reimbursement, null, [
                'amount' => $amount,
            ], null, $approval->reference());

            return $reimbursement->fresh(['approvalRequest', 'claimant']);
        });
    }

    public function recommend(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $reimbursement = $this->resolve($approval);

        if ((int) $reimbursement->claimant_id === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }

        if (! $actor->isManagement() && ! $actor->hasPermission('accounts.reimburse.approve') && ! $actor->hasRole('principal')) {
            throw new RuntimeException('Not allowed to recommend reimbursements.');
        }

        $result = $this->approvals->recommend($approval, $actor, ApprovalRequest::STATUS_PENDING_APPROVAL, $note);
        $reimbursement->status = Reimbursement::STATUS_PENDING_APPROVAL;
        $reimbursement->save();

        return $result;
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $reimbursement = $this->resolve($approval);

        if ((int) $reimbursement->claimant_id === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }

        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can approve reimbursements.');
        }

        return DB::transaction(function () use ($approval, $actor, $note, $reimbursement): ApprovalRequest {
            $result = $this->approvals->approve($approval, $actor, $note, false);

            if ($result->status === ApprovalRequest::STATUS_APPROVED) {
                $reimbursement->status = Reimbursement::STATUS_APPROVED;
                $reimbursement->save();
            }

            return $result;
        });
    }

    public function pay(Reimbursement $reimbursement, User $actor, string $paymentReference, ?string $note = null): Reimbursement
    {
        if ($reimbursement->status !== Reimbursement::STATUS_APPROVED) {
            throw new RuntimeException('Reimbursement must be approved before payment.');
        }

        $approval = $reimbursement->approvalRequest;
        if (! $approval?->isApproved()) {
            throw new RuntimeException('Approval is not complete.');
        }

        if ($approval->requires_dual_approval && ! $approval->dualApprovalSatisfied()) {
            throw new RuntimeException('Dual approval is required before payment.');
        }

        if (! $actor->hasPermission('accounts.expense.manage') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to pay reimbursements.');
        }

        if ((int) $reimbursement->claimant_id === (int) $actor->id) {
            throw new RuntimeException('You cannot pay your own claim.');
        }

        if (! $reimbursement->bill_path && ! $actor->isManagement()) {
            throw new RuntimeException('No bill is attached. Only management can pay without one.');
        }

        return DB::transaction(function () use ($reimbursement, $actor, $paymentReference, $note): Reimbursement {
            $voucherNo = $this->nextVoucherNo();
            $reimbursement->status = Reimbursement::STATUS_PAID;
            $reimbursement->voucher_no = $voucherNo;
            $reimbursement->payment_reference = $paymentReference;
            $reimbursement->paid_by = $actor->id;
            $reimbursement->paid_at = now();
            $reimbursement->save();

            $this->approvals->execute($reimbursement->approvalRequest, $actor, $paymentReference);
            app(Notifier::class)->users($reimbursement->claimant, 'Reimbursement paid', 'Voucher '.$voucherNo, 'reimbursement.paid');

            $this->auditLogger->log('accounts', 'reimbursement.pay', $reimbursement, null, [
                'voucher_no' => $voucherNo,
                'payment_reference' => $paymentReference,
            ], $note);

            return $reimbursement->fresh();
        });
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $result = $this->approvals->reject($approval, $actor, $note);
        $reimbursement = $this->resolve($approval);
        $reimbursement->status = Reimbursement::STATUS_REJECTED;
        $reimbursement->save();

        return $result;
    }

    private function nextVoucherNo(): string
    {
        $short = $this->settings->get('identity', 'short_name', 'MAPMV') ?: 'MAPMV';
        $year = now('Asia/Kolkata')->format('Y');
        $count = NumberSequence::next('reimbursement', Reimbursement::query()->whereNotNull('voucher_no')->count());

        return sprintf('RMB/%s-%s/%05d', $short, $year, $count);
    }

    private function resolve(ApprovalRequest $approval): Reimbursement
    {
        $id = (int) ($approval->payload['reimbursement_id'] ?? $approval->subject_id ?? 0);

        return Reimbursement::query()->findOrFail($id);
    }

    private function assertType(ApprovalRequest $approval): void
    {
        if ($approval->type !== ApprovalRequest::TYPE_REIMBURSEMENT) {
            throw new RuntimeException('Not a reimbursement request.');
        }
    }
}
