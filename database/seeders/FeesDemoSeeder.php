<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\FeeHead;
use App\Models\FeePlan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeStructureService;
use Illuminate\Database\Seeder;

class FeesDemoSeeder extends Seeder
{
    public function run(): void
    {
        /** @var FeeStructureService $structures */
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();

        $session = AcademicSession::query()->current()->first();
        $accountant = User::query()->where('email', 'accounts@school.test')->first()
            ?? User::query()->whereHas('role', fn ($q) => $q->where('code', 'accountant'))->first();
        $management = User::query()->where('email', 'management1@school.test')->first()
            ?? User::query()->whereHas('role', fn ($q) => $q->where('code', 'management_1'))->first();

        if (! $session || ! $accountant || ! $management) {
            return;
        }

        $class = SchoolClass::query()->where('code', 'NUR')->first()
            ?? SchoolClass::query()->orderBy('sort_order')->first();

        if (! $class) {
            return;
        }

        $existing = FeePlan::query()
            ->where('academic_session_id', $session->id)
            ->where('school_class_id', $class->id)
            ->where('status', FeePlan::STATUS_PUBLISHED)
            ->exists();

        if ($existing) {
            return;
        }

        $tuitionHeadId = (int) FeeHead::query()->where('code', 'TUITION')->value('id');
        $admissionHeadId = (int) FeeHead::query()->where('code', 'ADMISSION')->value('id');
        $annualHeadId = (int) FeeHead::query()->where('code', 'ANNUAL')->value('id');
        $transportHeadId = (int) FeeHead::query()->where('code', 'TRANSPORT')->value('id');
        $total = 12000.0;
        $third = 4000.0;
        $year = (int) $session->starts_on->format('Y');

        $plan = $structures->createDraft([
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'name' => 'Nursery annual plan',
            'late_fee_type' => FeePlan::LATE_FEE_FIXED,
            'late_fee_amount' => 100,
            'grace_days' => 7,
            'late_fee_cap' => 500,
            'items' => [
                ['fee_head_id' => $admissionHeadId, 'amount' => 5000, 'is_optional' => false, 'is_one_time' => true],
                ['fee_head_id' => $annualHeadId, 'amount' => 2000, 'is_optional' => false, 'is_one_time' => true],
                ['fee_head_id' => $tuitionHeadId, 'amount' => $total, 'is_optional' => false, 'is_one_time' => false],
                ['fee_head_id' => $transportHeadId, 'amount' => 9000, 'is_optional' => true, 'is_one_time' => false],
            ],
            'instalments' => [
                [
                    'name' => 'Apr Quarter',
                    'due_on' => sprintf('%d-04-15', $year),
                    'sequence' => 1,
                    'items' => [
                        ['fee_head_id' => $admissionHeadId, 'amount' => 5000],
                        ['fee_head_id' => $annualHeadId, 'amount' => 2000],
                        ['fee_head_id' => $tuitionHeadId, 'amount' => $third],
                        ['fee_head_id' => $transportHeadId, 'amount' => 9000],
                    ],
                ],
                [
                    'name' => 'Aug Quarter',
                    'due_on' => sprintf('%d-08-15', $year),
                    'sequence' => 2,
                    'items' => [['fee_head_id' => $tuitionHeadId, 'amount' => $third]],
                ],
                [
                    'name' => 'Dec Quarter',
                    'due_on' => sprintf('%d-12-15', $year),
                    'sequence' => 3,
                    'items' => [['fee_head_id' => $tuitionHeadId, 'amount' => $third]],
                ],
            ],
        ], $accountant);

        $approval = $structures->submitForPublish($plan, $accountant);
        $structures->approveAndPublish($approval, $management, 'Demo publish');

        Student::query()
            ->active()
            ->where('academic_session_id', $session->id)
            ->where('school_class_id', $class->id)
            ->each(fn (Student $student) => $structures->ensureAccountAndInvoices($student, $plan->fresh(['instalments.items'])));
    }
}
