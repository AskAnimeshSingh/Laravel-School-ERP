<?php

namespace Tests\Feature\Approvals;

use App\Models\AcademicSession;
use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\FeeHead;
use App\Models\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\FeeCollectionService;
use App\Services\FeeRefundService;
use App\Services\FeeStructureService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            AcademicStructureSeeder::class,
        ]);
    }

    public function test_dual_approval_needs_both_before_execute(): void
    {
        $accountant = User::factory()->role('accountant')->create();
        $mgmt1 = User::factory()->role('management_1')->create();
        $mgmt2 = User::factory()->role('management_2')->create();
        $payment = $this->postedPayment($accountant);

        $refunds = app(FeeRefundService::class);
        $approval = $refunds->request([
            'fee_payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'Duplicate payment',
            'requires_dual_approval' => true,
        ], $accountant);

        $refunds->approve($approval->fresh(), $mgmt1, 'First OK');
        $this->assertSame(ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL, $approval->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Dual approval is required before execution.');
        $refunds->execute($approval->fresh(), $accountant, 'REF-1');
    }

    public function test_approved_refund_cannot_execute_twice_and_preserves_payment(): void
    {
        $accountant = User::factory()->role('accountant')->create();
        $mgmt1 = User::factory()->role('management_1')->create();
        $mgmt2 = User::factory()->role('management_2')->create();
        $payment = $this->postedPayment($accountant);
        $originalAmount = (float) $payment->amount;

        $refunds = app(FeeRefundService::class);
        $approval = $refunds->request([
            'fee_payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'Excess',
            'requires_dual_approval' => true,
        ], $accountant);

        $refunds->approve($approval->fresh(), $mgmt1);
        $refunds->approve($approval->fresh(), $mgmt2);
        $this->assertSame(ApprovalRequest::STATUS_PENDING_EXECUTION, $approval->fresh()->status);

        $refunds->execute($approval->fresh(), $accountant, 'REF-OK');
        $this->assertSame(ApprovalRequest::STATUS_EXECUTED, $approval->fresh()->status);
        $this->assertEquals($originalAmount, (float) $payment->fresh()->amount);
        $this->assertSame(FeePayment::STATUS_POSTED, $payment->fresh()->status);
        $this->assertTrue((bool) ($approval->fresh()->payload['payment_preserved'] ?? false));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Approved refund cannot execute twice.');
        $refunds->execute($approval->fresh(), $accountant, 'REF-AGAIN');
    }

    public function test_accountant_cannot_approve_own_refund(): void
    {
        $accountant = User::factory()->role('accountant')->create();
        $payment = $this->postedPayment($accountant);

        $approval = app(FeeRefundService::class)->request([
            'fee_payment_id' => $payment->id,
            'amount' => 200,
            'reason' => 'Self',
        ], $accountant);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('You cannot act as approver on your own request.');
        app(FeeRefundService::class)->approve($approval->fresh(), $accountant);
    }

    public function test_every_financial_approval_stores_user_timestamp_decision(): void
    {
        $engine = app(ApprovalEngine::class);
        $creator = User::factory()->role('accountant')->create();
        $approver = User::factory()->role('management_1')->create();

        $request = $engine->create(
            ApprovalRequest::TYPE_FEE_WAIVER,
            'Audit trail check',
            $creator,
            null,
            100,
            false,
            [],
            ApprovalRequest::STATUS_PENDING_APPROVAL,
        );

        $engine->approve($request, $approver, 'Looks good');

        $this->assertDatabaseHas('approval_actions', [
            'approval_request_id' => $request->id,
            'action' => 'approve',
            'actor_id' => $approver->id,
            'decision_note' => 'Looks good',
        ]);

        $action = ApprovalAction::query()->where('approval_request_id', $request->id)->where('action', 'approve')->first();
        $this->assertNotNull($action?->created_at);
        $this->assertNotNull($action?->actor_id);
    }

    private function postedPayment(User $accountant): FeePayment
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
            'amount' => 1000,
            'mode' => FeePayment::MODE_CASH,
            'paid_on' => now()->toDateString(),
        ], $accountant);
    }
}
