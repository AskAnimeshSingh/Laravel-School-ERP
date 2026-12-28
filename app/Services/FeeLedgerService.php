<?php

namespace App\Services;

use App\Models\FeeAdjustment;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Refund;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Support\Money;
use Illuminate\Support\Collection;

class FeeLedgerService
{
    public function accountOutstanding(StudentFeeAccount $account): float
    {
        return (float) $account->invoices()
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->sum('outstanding_amount');
    }

    public function totalDues(?int $sessionId = null): float
    {
        return (float) FeeInvoice::query()
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->sum('outstanding_amount');
    }

    /**
     * @return array{
     *     account: StudentFeeAccount,
     *     original: float,
     *     waived: float,
     *     paid: float,
     *     late_fee: float,
     *     outstanding: float,
     *     invoices: Collection<int, FeeInvoice>,
     *     payments: Collection<int, FeePayment>,
     *     adjustments: Collection<int, FeeAdjustment>,
     *     formatted: array<string, string>
     * }
     */
    public function studentLedger(Student $student, int $sessionId): array
    {
        $account = StudentFeeAccount::query()
            ->with([
                'invoices.items.feeHead',
                'invoices.feeInstalment',
                'payments.receipt',
                'payments.allocations',
                'adjustments',
                'feePlan',
            ])
            ->where('student_id', $student->id)
            ->where('academic_session_id', $sessionId)
            ->first();

        if (! $account) {
            return [
                'account' => new StudentFeeAccount([
                    'student_id' => $student->id,
                    'academic_session_id' => $sessionId,
                    'opening_balance' => 0,
                    'status' => StudentFeeAccount::STATUS_ACTIVE,
                ]),
                'original' => 0.0,
                'waived' => 0.0,
                'paid' => 0.0,
                'late_fee' => 0.0,
                'outstanding' => 0.0,
                'invoices' => collect(),
                'payments' => collect(),
                'adjustments' => collect(),
                'refunds' => collect(),
                'refunded' => 0.0,
                'formatted' => [
                    'original' => Money::format(0),
                    'waived' => Money::format(0),
                    'paid' => Money::format(0),
                    'late_fee' => Money::format(0),
                    'outstanding' => Money::format(0),
                ],
            ];
        }

        $invoices = $account->invoices;
        $original = (float) $invoices->sum('original_amount');
        $waived = (float) $invoices->sum('waived_amount');
        $refunds = Refund::query()
            ->with('feePayment.receipt')
            ->where('student_id', $student->id)
            ->where('academic_session_id', $sessionId)
            ->latest()
            ->get();
        $refunded = (float) $refunds->where('status', Refund::STATUS_EXECUTED)->sum('amount');
        $paid = (float) $account->payments->where('status', FeePayment::STATUS_POSTED)->sum('amount') - $refunded;
        $lateFee = (float) $invoices->sum('late_fee_amount');
        $outstanding = (float) $invoices
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->sum('outstanding_amount');

        return [
            'account' => $account,
            'original' => $original,
            'waived' => $waived,
            'paid' => $paid,
            'late_fee' => $lateFee,
            'outstanding' => $outstanding,
            'invoices' => $invoices,
            'payments' => $account->payments,
            'adjustments' => $account->adjustments,
            'refunds' => $refunds,
            'refunded' => $refunded,
            'formatted' => [
                'original' => Money::format($original),
                'waived' => Money::format($waived),
                'paid' => Money::format($paid),
                'late_fee' => Money::format($lateFee),
                'outstanding' => Money::format($outstanding),
            ],
        ];
    }

    /**
     * @return Collection<int, array{student:Student, outstanding:float, overdue_days:int}>
     */
    public function defaulters(int $sessionId, float $minOutstanding = 1): Collection
    {
        $invoices = FeeInvoice::query()
            ->with(['student.schoolClass', 'student.section'])
            ->where('academic_session_id', $sessionId)
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->where('outstanding_amount', '>=', $minOutstanding)
            ->whereDate('due_on', '<', now()->toDateString())
            ->get()
            ->groupBy('student_id');

        return $invoices->map(function (Collection $rows) {
            /** @var FeeInvoice $first */
            $first = $rows->first();

            return [
                'student' => $first->student,
                'outstanding' => (float) $rows->sum('outstanding_amount'),
                'overdue_days' => (int) $rows->max(fn (FeeInvoice $invoice) => $invoice->due_on?->diffInDays(now(), true) ?? 0),
            ];
        })->sortByDesc('outstanding')->values();
    }
}
