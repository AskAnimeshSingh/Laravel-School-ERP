<?php

namespace App\Services\Reports;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\StudentAttendance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AnalyticsService
{
    /**
     * @return Collection<string, float>
     */
    public function collectionTrend(int $days = 14): Collection
    {
        $tz = 'Asia/Kolkata';
        $end = now($tz)->startOfDay();
        $start = $end->copy()->subDays($days - 1);

        $totals = FeePayment::query()
            ->where('status', FeePayment::STATUS_POSTED)
            ->whereDate('paid_on', '>=', $start->toDateString())
            ->whereDate('paid_on', '<=', $end->toDateString())
            ->selectRaw('paid_on, SUM(amount) as total')
            ->groupBy('paid_on')
            ->pluck('total', 'paid_on');

        $result = collect();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            $result[$key] = (float) ($totals[$key] ?? 0);
        }

        return $result;
    }

    /**
     * @return array{percentage: float, present: int, total: int, days: int}
     */
    public function attendancePercentage(int $sessionId, int $days = 30): array
    {
        $tz = 'Asia/Kolkata';
        $end = now($tz)->toDateString();
        $start = now($tz)->subDays($days)->toDateString();

        $query = StudentAttendance::query()
            ->where('academic_session_id', $sessionId)
            ->whereDate('attendance_date', '>=', $start)
            ->whereDate('attendance_date', '<=', $end);

        $total = (clone $query)->count();

        if ($total === 0) {
            return [
                'percentage' => 0.0,
                'present' => 0,
                'total' => 0,
                'days' => $days,
            ];
        }

        $present = (clone $query)
            ->whereIn('status', [StudentAttendance::PRESENT, StudentAttendance::LATE])
            ->count();

        return [
            'percentage' => round(($present / $total) * 100, 1),
            'present' => $present,
            'total' => $total,
            'days' => $days,
        ];
    }

    /**
     * @return array<string, float>
     */
    public function duesAging(int $sessionId): array
    {
        $today = Carbon::now('Asia/Kolkata')->startOfDay();

        $buckets = [
            '0-30' => 0.0,
            '31-60' => 0.0,
            '61-90' => 0.0,
            '90+' => 0.0,
        ];

        FeeInvoice::query()
            ->where('academic_session_id', $sessionId)
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->where('outstanding_amount', '>', 0)
            ->cursor()
            ->each(function (FeeInvoice $invoice) use ($today, &$buckets): void {
                $due = $invoice->due_on ? Carbon::parse($invoice->due_on)->startOfDay() : $today;
                $days = (int) $due->diffInDays($today, false);
                $days = max(0, $days);
                $amount = (float) $invoice->outstanding_amount;

                if ($days <= 30) {
                    $buckets['0-30'] += $amount;
                } elseif ($days <= 60) {
                    $buckets['31-60'] += $amount;
                } elseif ($days <= 90) {
                    $buckets['61-90'] += $amount;
                } else {
                    $buckets['90+'] += $amount;
                }
            });

        return $buckets;
    }
}
