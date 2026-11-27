<?php

namespace App\Services;

use App\Models\DailyCashClosing;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\FeeReceipt;
use App\Models\StudentFeeAccount;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FeeCollectionService
{
    public function __construct(
        private FeeLedgerService $ledger,
        private AuditLogger $auditLogger,
        private SettingsService $settings,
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

        return DB::transaction(function () use ($data, $actor, $amount, $mode): FeePayment {
            /** @var StudentFeeAccount $account */
            $account = StudentFeeAccount::query()->with(['invoices' => fn ($q) => $q->orderBy('due_on')])->findOrFail($data['student_fee_account_id']);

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

            $this->bustWidgetCache();

            return $payment->fresh(['receipt', 'allocations.feeInvoice']);
        });
    }

    public function reverse(FeePayment $payment, User $actor, string $reason): FeePayment
    {
        if (! $payment->isPosted()) {
            throw new RuntimeException('Payment is already reversed.');
        }

        return DB::transaction(function () use ($payment, $actor, $reason): FeePayment {
            $payment->load(['allocations.feeInvoice', 'receipt']);

            foreach ($payment->allocations as $allocation) {
                $invoice = $allocation->feeInvoice;
                if (! $invoice) {
                    continue;
                }

                $invoice->paid_amount = max(0, round((float) $invoice->paid_amount - (float) $allocation->amount, 2));
                $invoice->outstanding_amount = round(
                    (float) $invoice->original_amount
                    + (float) $invoice->late_fee_amount
                    - (float) $invoice->waived_amount
                    - (float) $invoice->paid_amount,
                    2,
                );
                $invoice->status = $this->statusForInvoice($invoice);
                $invoice->save();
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

            $this->auditLogger->log('fees', 'payment.reverse', $payment, null, [
                'reason' => $reason,
            ]);

            $this->bustWidgetCache();

            return $payment->fresh(['receipt', 'allocations']);
        });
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
        $summary = $this->collectionSummaryForDate($day);

        $closing = DailyCashClosing::query()->updateOrCreate(
            ['closing_date' => $day],
            [
                'cash_total' => $summary['cash'],
                'upi_total' => $summary['upi'],
                'bank_total' => $summary['bank'],
                'cheque_total' => $summary['cheque'],
                'grand_total' => $summary['total'],
                'receipt_count' => $summary['receipt_count'],
                'closed_by' => $actor->id,
                'notes' => $notes,
            ],
        );

        $this->auditLogger->log('fees', 'cash.close', $closing, null, $summary);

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
            $invoice->outstanding_amount = round(
                (float) $invoice->original_amount
                + (float) $invoice->late_fee_amount
                - (float) $invoice->waived_amount
                - (float) $invoice->paid_amount,
                2,
            );
            $invoice->status = $this->statusForInvoice($invoice);
            $invoice->save();

            $remaining = round($remaining - $apply, 2);
        }

        if ($remaining > 0.009) {
            throw new RuntimeException('Unable to allocate full payment to open invoices.');
        }
    }

    private function statusForInvoice(FeeInvoice $invoice): string
    {
        if ((float) $invoice->outstanding_amount <= 0.009) {
            return FeeInvoice::STATUS_PAID;
        }

        if ((float) $invoice->paid_amount > 0 || (float) $invoice->waived_amount > 0) {
            return FeeInvoice::STATUS_PARTIAL;
        }

        return FeeInvoice::STATUS_OPEN;
    }

    private function nextReceiptNo(int $sessionId): string
    {
        $sessionName = $this->settings->get('identity', 'short_name', 'MAPMV') ?: 'MAPMV';
        $year = now('Asia/Kolkata')->format('Y');
        $count = FeeReceipt::query()->count() + 1;

        return sprintf('RCP/%s-%s/%05d', $sessionName, $year, $count);
    }

    private function bustWidgetCache(): void
    {
        Cache::flush();
    }
}
