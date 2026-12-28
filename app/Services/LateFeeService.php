<?php

namespace App\Services;

use App\Models\FeeInvoice;
use App\Models\FeePlan;
use App\Models\StudentFeeAccount;
use Illuminate\Support\Facades\DB;

/**
 * Adds the late fee defined on a fee plan to overdue invoices. Safe to run repeatedly:
 * it sets the amount that is due today rather than adding to it, and never lowers it.
 */
class LateFeeService
{
    public function apply(?StudentFeeAccount $account = null): int
    {
        $today = now('Asia/Kolkata')->startOfDay();
        $changed = 0;

        FeeInvoice::query()
            ->with('account.feePlan')
            ->when($account, fn ($q) => $q->where('student_fee_account_id', $account->id))
            ->whereIn('status', [FeeInvoice::STATUS_OPEN, FeeInvoice::STATUS_PARTIAL])
            ->whereDate('due_on', '<', $today->toDateString())
            ->chunkById(200, function ($invoices) use ($today, &$changed): void {
                foreach ($invoices as $invoice) {
                    $plan = $invoice->account?->feePlan;
                    if (! $plan || $plan->late_fee_type === FeePlan::LATE_FEE_NONE) {
                        continue;
                    }

                    $daysLate = (int) $invoice->due_on->startOfDay()->diffInDays($today->toDateString(), true) - (int) $plan->grace_days;
                    if ($daysLate <= 0) {
                        continue;
                    }

                    $fee = (float) $plan->late_fee_amount * ($plan->late_fee_type === FeePlan::LATE_FEE_PER_DAY ? $daysLate : 1);
                    if ($plan->late_fee_cap !== null) {
                        $fee = min($fee, (float) $plan->late_fee_cap);
                    }
                    $fee = round($fee, 2);

                    if ($fee <= (float) $invoice->late_fee_amount) {
                        continue;
                    }

                    DB::transaction(function () use ($invoice, $fee): void {
                        $invoice->late_fee_amount = $fee;
                        $invoice->recalculate();
                    });
                    $changed++;
                }
            });

        return $changed;
    }
}
