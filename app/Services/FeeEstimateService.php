<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\FeePlan;
use App\Models\SchoolClass;

class FeeEstimateService
{
    /**
     * Build a parent-facing year estimate from the published class fee plan.
     *
     * Indian school practice: show compulsory (fixed) charges for the year,
     * one-time admission charges, optional add-ons separately, plus instalment schedule.
     *
     * @return array{
     *     available: bool,
     *     plan_id:?int,
     *     plan_name:?string,
     *     class_name:?string,
     *     session_name:?string,
     *     currency:string,
     *     fixed_lines:list<array{head_id:int,code:?string,name:string,amount:float,is_one_time:bool}>,
     *     optional_lines:list<array{head_id:int,code:?string,name:string,amount:float,is_one_time:bool}>,
     *     one_time_total:float,
     *     fixed_year_total:float,
     *     optional_total:float,
     *     estimated_payable_if_no_optional:float,
     *     estimated_payable_with_all_optional:float,
     *     instalments:list<array{name:string,due_on:?string,amount:float,items:list<array{name:string,amount:float,is_optional:bool}>}>,
     *     notes:list<string>,
     *     message:?string
     * }
     */
    public function forClassAndSession(int $schoolClassId, int $academicSessionId): array
    {
        $class = SchoolClass::query()->find($schoolClassId);
        $session = AcademicSession::query()->find($academicSessionId);

        $plan = FeePlan::query()
            ->with(['items.feeHead', 'instalments.items.feeHead', 'schoolClass', 'academicSession'])
            ->where('academic_session_id', $academicSessionId)
            ->where('school_class_id', $schoolClassId)
            ->where('status', FeePlan::STATUS_PUBLISHED)
            ->latest('published_at')
            ->first();

        if (! $plan) {
            return [
                'available' => false,
                'plan_id' => null,
                'plan_name' => null,
                'class_name' => $class?->name,
                'session_name' => $session?->name,
                'currency' => 'INR',
                'fixed_lines' => [],
                'optional_lines' => [],
                'one_time_total' => 0.0,
                'fixed_year_total' => 0.0,
                'optional_total' => 0.0,
                'estimated_payable_if_no_optional' => 0.0,
                'estimated_payable_with_all_optional' => 0.0,
                'instalments' => [],
                'notes' => [],
                'message' => 'No published fee structure for this class and session yet. Ask accounts to publish a plan before quoting parents.',
            ];
        }

        $fixedLines = [];
        $optionalLines = [];
        $oneTimeTotal = 0.0;
        $fixedYearTotal = 0.0;
        $optionalTotal = 0.0;

        foreach ($plan->items as $item) {
            $isOptional = (bool) ($item->is_optional || $item->feeHead?->is_optional);
            $isOneTime = (bool) ($item->is_one_time || $item->feeHead?->is_one_time);
            $amount = round((float) $item->amount, 2);
            $line = [
                'head_id' => (int) $item->fee_head_id,
                'code' => $item->feeHead?->code,
                'name' => $item->feeHead?->name_en ?? 'Fee',
                'amount' => $amount,
                'is_one_time' => $isOneTime,
            ];

            if ($isOptional) {
                $optionalLines[] = $line;
                $optionalTotal = round($optionalTotal + $amount, 2);
            } else {
                $fixedLines[] = $line;
                $fixedYearTotal = round($fixedYearTotal + $amount, 2);
                if ($isOneTime) {
                    $oneTimeTotal = round($oneTimeTotal + $amount, 2);
                }
            }
        }

        $instalments = [];
        foreach ($plan->instalments->sortBy('sequence') as $instalment) {
            $items = [];
            $amount = 0.0;
            foreach ($instalment->items as $instItem) {
                $isOptional = (bool) ($instItem->feeHead?->is_optional);
                $lineAmount = round((float) $instItem->amount, 2);
                $items[] = [
                    'name' => $instItem->feeHead?->name_en ?? 'Fee',
                    'amount' => $lineAmount,
                    'is_optional' => $isOptional,
                ];
                if (! $isOptional) {
                    $amount = round($amount + $lineAmount, 2);
                }
            }

            $instalments[] = [
                'name' => $instalment->name,
                'due_on' => optional($instalment->due_on)->format('Y-m-d'),
                'amount' => $amount,
                'items' => $items,
            ];
        }

        return [
            'available' => true,
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'class_name' => $plan->schoolClass?->name ?? $class?->name,
            'session_name' => $plan->academicSession?->name ?? $session?->name,
            'currency' => 'INR',
            'fixed_lines' => $fixedLines,
            'optional_lines' => $optionalLines,
            'one_time_total' => $oneTimeTotal,
            'fixed_year_total' => $fixedYearTotal,
            'optional_total' => $optionalTotal,
            'estimated_payable_if_no_optional' => $fixedYearTotal,
            'estimated_payable_with_all_optional' => round($fixedYearTotal + $optionalTotal, 2),
            'instalments' => $instalments,
            'notes' => [
                'Fixed fees are compulsory for the academic year (tuition/annual/exam etc.).',
                'One-time charges (admission / caution) apply for new admissions.',
                'Optional fees (transport, activity, meals) are quoted separately and charged only if opted.',
                'Books, uniforms and board exam fees are usually excluded unless listed above.',
            ],
            'message' => null,
        ];
    }

    public function publishedPlanFor(int $schoolClassId, int $academicSessionId): ?FeePlan
    {
        return FeePlan::query()
            ->with(['instalments.items.feeHead', 'items.feeHead'])
            ->where('academic_session_id', $academicSessionId)
            ->where('school_class_id', $schoolClassId)
            ->where('status', FeePlan::STATUS_PUBLISHED)
            ->latest('published_at')
            ->first();
    }
}
