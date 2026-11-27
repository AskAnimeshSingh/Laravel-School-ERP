<?php

namespace Tests\Support;

use App\Models\AcademicSession;
use App\Models\FeeHead;
use App\Models\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeCollectionService;
use App\Services\FeeStructureService;

trait PostsFeePayments
{
    protected function postedPayment(User $accountant, float $amount = 1000): FeePayment
    {
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();
        $management = User::factory()->role('management_1')->create();
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $headId = (int) FeeHead::query()->where('code', 'TUITION')->value('id');

        $student = Student::factory()->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
        ]);

        $plan = $structures->createDraft([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'name' => 'Nursery plan',
            'items' => [['fee_head_id' => $headId, 'amount' => 9000]],
            'instalments' => [[
                'name' => 'Annual',
                'due_on' => now()->addDays(10)->toDateString(),
                'items' => [['fee_head_id' => $headId, 'amount' => 9000]],
            ]],
        ], $accountant);

        $approval = $structures->submitForPublish($plan, $accountant);
        $structures->approveAndPublish($approval, $management);

        $account = $student->fresh()->feeAccounts()->firstOrFail();

        return app(FeeCollectionService::class)->collect([
            'student_fee_account_id' => $account->id,
            'amount' => $amount,
            'mode' => FeePayment::MODE_CASH,
            'paid_on' => now()->toDateString(),
        ], $accountant);
    }
}
