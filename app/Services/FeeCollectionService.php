<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\DailyCashClosing;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\FeeReceipt;
use App\Models\Refund;
use App\Models\StudentFeeAccount;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FeeCollectionService
{
    public function __construct(
        private FeeLedgerService $ledger,
        private AuditLogger $auditLogger,
        private SettingsService $settings,
        private LateFeeService $lateFees,
        private ApprovalEngine $approvals,
    ) {}

    /**
     * @param  array{student_fee_account_id:int, amount:float|int|string, mode:string, paid_on:string, reference_no?:string|null, cheque_no?:string|null, notes?:string|null, invoice_ids?:list<int>}  $data
     */
    public function collect(array $data, User $actor): FeePayment
    {
        if (! $actor->hasPermission('fees.collect') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to collect fees.');
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        $mode = $data['mode'];
        if (! in_array($mode, [FeePayment::MODE_CASH, FeePayment::MODE_UPI, FeePayment::MODE_BANK, FeePayment::MODE_CHEQUE], true)) {
            throw new RuntimeException('Invalid payment mode.');
        }

        if ($mode === FeePayment::MODE_UPI && empty($data['reference_no'])) {
            throw new RuntimeException('UPI reference is required.');
        }

        if ($mode === FeePayment::MODE_CHEQUE && empty($data['cheque_no'])) {
            throw new RuntimeException('Cheque number is required.');
        }

        $paidOn = Carbon::parse($data['paid_on'])->toDateString();
        if ($paidOn > now('Asia/Kolkata')->toDateString()) {
            throw new RuntimeException('Payment date cannot be in the future.');
        }

        if (! $actor->isManagement() && DailyCashClosing::query()->whereDate('closing_date', $paidOn)->exists()) {
            throw new RuntimeException('The cash book for that date is already closed.');
        }

        if ($mode === FeePayment::MODE_UPI && FeePayment::query()->where('mode', $mode)->where('reference_no', $data['reference_no'])->where('status', FeePayment::STATUS_POSTED)->exists()) {
            throw new RuntimeException('This UPI reference is already recorded against a receipt.');
        }

        return DB::transaction(function () use ($data, $actor, $amount, $mode): FeePayment {
            /** @var StudentFeeAccount $account */
            $account = StudentFeeAccount::query()->lockForUpdate()->findOrFail($data['student_fee_account_id']);
            $this->lateFees->apply($account);

            $outstanding = $this->ledger->accountOutstanding($account);
            if ($amount > $outstanding + 0.009) {
                throw new RuntimeException('Amount exceeds outstanding dues of ₹'.number_format($outstanding, 2));
            }

            $payment = FeePayment::query()->create([
                'student_fee_account_id' => $account->id,
                'student_id' => $account->student_id,
                'academic_session_id' => $account->academic_session_id,
                'mode' => $mode,
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'cheque_no' => $data['cheque_no'] ?? null,
                'cheque_status' => $mode === FeePayment::MODE_CHEQUE ? FeePayment::CHEQUE_PENDING : null,
                'paid_on' => $data['paid_on'],
                'status' => FeePayment::STATUS_POSTED,
                'recorded_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->allocate($payment, $account, $amount, $data['invoice_ids'] ?? []);

            $receipt = FeeReceipt::query()->create([
                'fee_payment_id' => $payment->id,
                'receipt_no' => $this->nextReceiptNo($account->academic_session_id),
                'issued_at' => now(),
                'issued_by' => $actor->id,
                'is_reversed' => false,
            ]);

            $this->auditLogger->log('fees', 'payment.collect', $payment, null, [
                'amount' => $amount,
                'mode' => $mode,
                'receipt_no' => $receipt->receipt_no,
            ]);

            app(Notifier::class)->guardiansOf([$payment->student_id], 'Fee received', 'Receipt '.$receipt->receipt_no.' is ready in the parent portal.', 'fees.receipt');

            return $payment->fresh(['receipt', 'allocations.feeInvoice']);
        });
    }

    /**
     * Accounts cannot undo their own receipts: they ask, and management decides.
     */
    public function requestReversal(FeePayment $payment, User $actor, string $reason): ApprovalRequest
    {
        if (! $actor->hasPermission('fees.collect')) {
            throw new RuntimeException('Not allowed to request a reversal.');
        }

        $this->assertReversible($payment);

        $open = ApprovalRequest::query()
            ->where('type', ApprovalRequest::TYPE_PAYMENT_REVERSAL)
            ->where('subject_type', FeePayment::class)
            ->where('subject_id', $payment->id)
            ->where('status', ApprovalRequest::STATUS_PENDING_APPROVAL)
            ->exists();

        if ($open) {
            throw new RuntimeException('A reversal for this receipt is already waiting for approval.');
        }

        return $this->approvals->create(
            ApprovalRequest::TYPE_PAYMENT_REVERSAL,
            'Reverse receipt '.($payment->receipt?->receipt_no ?? '#'.$payment->id),
            $actor,
            $payment,
            (float) $payment->amount,
            false,
            ['fee_payment_id' => $payment->id, 'reason' => $reason],
            ApprovalRequest::STATUS_PENDING_APPROVAL,
        );
    }

    public function approveReversal(ApprovalRequest $approval, User $actor, ?string $note = null): FeePayment
    {
        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can approve a reversal.');
        }

        return DB::transaction(function () use ($approval, $actor, $note): FeePayment {
            $this->approvals->approve($approval, $actor, $note);
            $payment = FeePayment::query()->findOrFail((int) $approval->payload['fee_payment_id']);
            $reversed = $this->reverse($payment, $actor, (string) $approval->payload['reason']);
            $this->approvals->execute($approval->fresh(), $actor, $note);

            return $reversed;
        });
    }

    public function reverse(FeePayment $payment, User $actor, string $reason): FeePayment
    {
        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can reverse a receipt. Raise a reversal request instead.');
        }

        return DB::transaction(function () use ($payment, $actor, $reason): FeePayment {
            $payment = FeePayment::query()->lockForUpdate()->findOrFail($payment->id);
            $this->assertReversible($payment);
            $payment->load(['allocations.feeInvoice', 'receipt']);

            foreach ($payment->allocations as $allocation) {
                $invoice = $allocation->feeInvoice;
                if (! $invoice) {
                    continue;
                }

                $invoice->paid_amount = max(0, round((float) $invoice->paid_amount - (float) $allocation->amount, 2));
                $invoice->recalculate();
            }

            $payment->status = FeePayment::STATUS_REVERSED;
            $payment->reversed_at = now();
            $payment->reversed_by = $actor->id;
            $payment->reverse_reason = $reason;
            $payment->save();

            if ($payment->receipt) {
                $payment->receipt->is_reversed = true;
                $payment->receipt->save();
            }

            $this->auditLogger->log('fees', 'payment.reverse', $payment, ['status' => FeePayment::STATUS_POSTED], [
                'status' => $payment->status,
                'reason' => $reason,
            ], $reason);

            return $payment->fresh(['receipt', 'allocations']);
        });
    }

    private function assertReversible(FeePayment $payment): void
    {
        if (! $payment->isPosted()) {
            throw new RuntimeException('Payment is already reversed.');
        }

        if (Refund::query()->where('fee_payment_id', $payment->id)->whereNotIn('status', [Refund::STATUS_REJECTED, Refund::STATUS_CANCELLED])->exists()) {
            throw new RuntimeException('This receipt has a refund against it and cannot be reversed.');
        }
    }

    /**
     * @return array{cash:float, upi:float, bank:float, cheque:float, total:float, receipt_count:int}
     */
    public function collectionSummaryForDate(Carbon|string $date): array
    {
        $day = Carbon::parse($date)->toDateString();

        $rows = FeePayment::query()
            ->whereDate('paid_on', $day)
            ->where('status', FeePayment::STATUS_POSTED)
            ->selectRaw('mode, SUM(amount) as total, COUNT(*) as cnt')
            ->groupBy('mode')
            ->get()
            ->keyBy('mode');

        $cash = (float) ($rows[FeePayment::MODE_CASH]->total ?? 0);
        $upi = (float) ($rows[FeePayment::MODE_UPI]->total ?? 0);
        $bank = (float) ($rows[FeePayment::MODE_BANK]->total ?? 0);
        $cheque = (float) ($rows[FeePayment::MODE_CHEQUE]->total ?? 0);

        return [
            'cash' => $cash,
            'upi' => $upi,
            'bank' => $bank,
            'cheque' => $cheque,
            'total' => $cash + $upi + $bank + $cheque,
            'receipt_count' => (int) $rows->sum('cnt'),
        ];
    }

    public function closeDay(Carbon|string $date, User $actor, ?string $notes = null): DailyCashClosing
    {
        $day = Carbon::parse($date)->toDateString();

        if ($day > now('Asia/Kolkata')->toDateString()) {
            throw new RuntimeException('A future date cannot be closed.');
        }

        $existing = DailyCashClosing::query()->whereDate('closing_date', $day)->first();
        if ($existing && ! $actor->isManagement()) {
            throw new RuntimeException('That day is already closed. Only management can close it again.');
        }

        $summary = $this->collectionSummaryForDate($day);
        $values = [
            'cash_total' => $summary['cash'],
            'upi_total' => $summary['upi'],
            'bank_total' => $summary['bank'],
            'cheque_total' => $summary['cheque'],
            'grand_total' => $summary['total'],
            'receipt_count' => $summary['receipt_count'],
            'closed_by' => $actor->id,
            'notes' => $notes,
        ];
        $old = $existing?->only(array_keys($values));

        $closing = $existing ?? new DailyCashClosing(['closing_date' => $day]);
        $closing->fill($values)->save();

        $this->auditLogger->log('fees', 'cash.close', $closing, $old, $summary);

        return $closing;
    }

    /**
     * @param  list<int>  $invoiceIds
     */
    private function allocate(FeePayment $payment, StudentFeeAccount $account, float $amount, array $invoiceIds): void
    {
        $invoices = $account->invoices()
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->when($invoiceIds !== [], fn ($q) => $q->whereIn('id', $invoiceIds))
            ->orderBy('due_on')
            ->lockForUpdate()
            ->get();

        $remaining = $amount;

        foreach ($invoices as $invoice) {
            if ($remaining <= 0) {
                break;
            }

            $due = (float) $invoice->outstanding_amount;
            if ($due <= 0) {
                continue;
            }

            $apply = min($due, $remaining);

            FeePaymentAllocation::query()->create([
                'fee_payment_id' => $payment->id,
                'fee_invoice_id' => $invoice->id,
                'amount' => $apply,
            ]);

            $invoice->paid_amount = round((float) $invoice->paid_amount + $apply, 2);
            $invoice->recalculate();

            $remaining = round($remaining - $apply, 2);
        }

        if ($remaining > 0.009) {
            throw new RuntimeException('Unable to allocate full payment to open invoices.');
        }
    }

    private function nextReceiptNo(int $sessionId): string
    {
        $short = $this->settings->get('identity', 'short_name', 'MAPMV') ?: 'MAPMV';
        $year = now('Asia/Kolkata')->format('Y');
        $number = NumberSequence::next('receipt', FeeReceipt::query()->count());

        return sprintf('RCP/%s-%s/%05d', $short, $year, $number);
    }
}
