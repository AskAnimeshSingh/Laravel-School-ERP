<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\FeeAdjustment;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceItem;
use App\Models\StudentFeeAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FeeWaiverService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{student_fee_account_id:int, amount:float|int|string, type?:string, reason:string, fee_invoice_id?:int|null, effective_from?:string|null, effective_to?:string|null}  $data
     */
    public function request(array $data, User $actor): FeeAdjustment
    {
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new RuntimeException('Waiver amount must be greater than zero.');
        }

        /** @var StudentFeeAccount $account */
        $account = StudentFeeAccount::query()->findOrFail($data['student_fee_account_id']);

        $open = (float) FeeInvoice::query()
            ->where('student_fee_account_id', $account->id)
            ->when($data['fee_invoice_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->sum('outstanding_amount');
        $waiting = (float) FeeAdjustment::query()
            ->where('student_fee_account_id', $account->id)
            ->where('status', FeeAdjustment::STATUS_PENDING)
            ->sum('amount');

        if ($amount > $open - $waiting + 0.009) {
            throw new RuntimeException('Waiver exceeds the dues still open (₹'.number_format(max(0, $open - $waiting), 2).' after pending requests).');
        }

        return DB::transaction(function () use ($data, $actor, $amount, $account): FeeAdjustment {
            $adjustment = FeeAdjustment::query()->create([
                'student_fee_account_id' => $account->id,
                'student_id' => $account->student_id,
                'academic_session_id' => $account->academic_session_id,
                'type' => $data['type'] ?? FeeAdjustment::TYPE_WAIVER,
                'amount' => $amount,
                'status' => FeeAdjustment::STATUS_PENDING,
                'effective_from' => $data['effective_from'] ?? now()->toDateString(),
                'effective_to' => $data['effective_to'] ?? null,
                'fee_invoice_id' => $data['fee_invoice_id'] ?? null,
                'reason' => $data['reason'],
                'created_by' => $actor->id,
            ]);

            $next = $actor->hasRole('accountant') || $actor->isManagement()
                ? ApprovalRequest::STATUS_PENDING_RECOMMEND
                : ApprovalRequest::STATUS_PENDING_VERIFY;

            if ($actor->hasRole('principal')) {
                $next = ApprovalRequest::STATUS_PENDING_APPROVAL;
            }

            $approval = $this->approvals->create(
                $adjustment->type === FeeAdjustment::TYPE_SCHOLARSHIP
                    ? ApprovalRequest::TYPE_SCHOLARSHIP
                    : ApprovalRequest::TYPE_FEE_WAIVER,
                ucfirst($adjustment->type).' for student #'.$account->student_id,
                $actor,
                $adjustment,
                $amount,
                false,
                [
                    'fee_adjustment_id' => $adjustment->id,
                    'student_fee_account_id' => $account->id,
                ],
                $next,
            );

            $adjustment->approval_request_id = $approval->id;
            $adjustment->save();

            $this->auditLogger->log('fees', 'waiver.request', $adjustment, null, [
                'amount' => $amount,
            ], $data['reason'], $approval->reference());

            return $adjustment->fresh(['approvalRequest']);
        });
    }

    public function verify(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        if (! $actor->hasPermission('fees.waiver.verify') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to verify waivers.');
        }

        return $this->approvals->verify($approval, $actor, ApprovalRequest::STATUS_PENDING_RECOMMEND, $note);
    }

    public function recommend(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        if (! $actor->hasPermission('fees.waiver.recommend') && ! $actor->hasRole('principal') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to recommend waivers.');
        }

        if ($actor->isManagement()) {
            // Management can skip recommend and approve directly when at recommend step.
            return $this->approvals->recommend($approval, $actor, ApprovalRequest::STATUS_PENDING_APPROVAL, $note);
        }

        return $this->approvals->recommend($approval, $actor, ApprovalRequest::STATUS_PENDING_APPROVAL, $note);
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): FeeAdjustment
    {
        $this->assertType($approval);

        if (! $actor->isManagement() && ! $actor->hasPermission('fees.waiver.approve')) {
            throw new RuntimeException('Only management can approve fee waivers.');
        }

        if ($actor->hasRole('principal') && ! $actor->isManagement()) {
            throw new RuntimeException('Principal cannot approve fee waivers.');
        }

        // One transaction: if the waiver cannot be applied, the approval is rolled back too.
        return DB::transaction(function () use ($approval, $actor, $note): FeeAdjustment {
            $this->approvals->approve($approval, $actor, $note, false);
            $this->approvals->execute($approval, $actor, $note, function (ApprovalRequest $request): void {
                $adjustment = FeeAdjustment::query()->findOrFail((int) ($request->payload['fee_adjustment_id'] ?? $request->subject_id));
                $this->applyWaiver($adjustment);
            });

            return FeeAdjustment::query()->findOrFail((int) ($approval->payload['fee_adjustment_id'] ?? $approval->subject_id));
        });
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): FeeAdjustment
    {
        $this->assertType($approval);
        $this->approvals->reject($approval, $actor, $note);

        $adjustment = FeeAdjustment::query()->findOrFail((int) ($approval->payload['fee_adjustment_id'] ?? $approval->subject_id));
        $adjustment->status = FeeAdjustment::STATUS_REJECTED;
        $adjustment->save();

        $this->auditLogger->log('fees', 'waiver.reject', $adjustment, null, null, $note, $approval->reference());
        app(Notifier::class)->guardiansOf([$adjustment->student_id], ucfirst($adjustment->type).' request not approved', 'Please contact the school office for details.', 'fees.waiver');

        return $adjustment;
    }

    public function applyWaiver(FeeAdjustment $adjustment): FeeAdjustment
    {
        return DB::transaction(function () use ($adjustment): FeeAdjustment {
            $remaining = (float) $adjustment->amount;

            $invoices = FeeInvoice::query()
                ->where('student_fee_account_id', $adjustment->student_fee_account_id)
                ->when($adjustment->fee_invoice_id, fn ($q) => $q->where('id', $adjustment->fee_invoice_id))
                ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
                ->orderBy('due_on')
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }

                $applicable = min((float) $invoice->outstanding_amount, $remaining);
                if ($applicable <= 0) {
                    continue;
                }

                $invoice->waived_amount = round((float) $invoice->waived_amount + $applicable, 2);
                $invoice->recalculate();
                $this->spreadOverItems($invoice, $applicable);

                $remaining = round($remaining - $applicable, 2);
            }

            if ($remaining > 0.009) {
                throw new RuntimeException('Waiver amount exceeds open invoice dues.');
            }

            $adjustment->status = FeeAdjustment::STATUS_ACTIVE;
            $adjustment->save();
            app(Notifier::class)->guardiansOf([$adjustment->student_id], ucfirst($adjustment->type).' approved', 'The fee ledger has been updated.', 'fees.waiver');

            $this->auditLogger->log('fees', 'waiver.apply', $adjustment, null, [
                'amount' => $adjustment->amount,
                'original_preserved' => true,
            ], null, $adjustment->approvalRequest?->reference());

            return $adjustment->fresh();
        });
    }

    /** Spreads a waiver over the invoice lines so no line goes below zero. */
    private function spreadOverItems(FeeInvoice $invoice, float $amount): void
    {
        foreach ($invoice->items()->orderByDesc('payable_amount')->get() as $item) {
            /** @var FeeInvoiceItem $item */
            $part = max(0, min($amount, (float) $item->original_amount - (float) $item->waived_amount));
            $item->waived_amount = round((float) $item->waived_amount + $part, 2);
            $item->payable_amount = round((float) $item->original_amount - (float) $item->waived_amount, 2);
            $item->save();
            $amount = round($amount - $part, 2);
        }
    }

    /** Stops a concession that is in force. What was already paid or settled stays as it is. */
    public function cancel(FeeAdjustment $adjustment, User $actor, string $reason): FeeAdjustment
    {
        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can cancel an approved concession.');
        }

        if (! $adjustment->isActive()) {
            throw new RuntimeException('Only an active concession can be cancelled.');
        }

        return DB::transaction(function () use ($adjustment, $reason): FeeAdjustment {
            $remaining = (float) $adjustment->amount;

            $invoices = FeeInvoice::query()
                ->where('student_fee_account_id', $adjustment->student_fee_account_id)
                ->when($adjustment->fee_invoice_id, fn ($q, $id) => $q->whereKey($id))
                ->where('waived_amount', '>', 0)
                ->orderByDesc('due_on')
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                $back = min($remaining, (float) $invoice->waived_amount);
                if ($back <= 0) {
                    continue;
                }

                $invoice->waived_amount = round((float) $invoice->waived_amount - $back, 2);
                $invoice->recalculate();
                $left = $back;
                foreach ($invoice->items()->where('waived_amount', '>', 0)->get() as $item) {
                    $part = min($left, (float) $item->waived_amount);
                    $item->waived_amount = round((float) $item->waived_amount - $part, 2);
                    $item->payable_amount = round((float) $item->original_amount - (float) $item->waived_amount, 2);
                    $item->save();
                    $left = round($left - $part, 2);
                }
                $remaining = round($remaining - $back, 2);
            }

            $adjustment->update(['status' => FeeAdjustment::STATUS_CANCELLED, 'effective_to' => now('Asia/Kolkata')->toDateString()]);
            $this->auditLogger->log('fees', 'waiver.cancel', $adjustment, ['status' => FeeAdjustment::STATUS_ACTIVE], ['status' => FeeAdjustment::STATUS_CANCELLED], $reason);

            return $adjustment;
        });
    }

    private function assertType(ApprovalRequest $approval): void
    {
        if (! in_array($approval->type, [ApprovalRequest::TYPE_FEE_WAIVER, ApprovalRequest::TYPE_SCHOLARSHIP], true)) {
            throw new RuntimeException('Not a fee waiver/scholarship request.');
        }
    }
}
