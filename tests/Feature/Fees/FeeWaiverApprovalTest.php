<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\ApprovalRequest;
use App\Models\FeeAdjustment;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Models\User;
use App\Services\FeeLedgerService;
use App\Services\FeeStructureService;
use App\Services\FeeWaiverService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeWaiverApprovalTest extends TestCase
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

    public function test_principal_cannot_approve_waiver_alone(): void
    {
        [$account] = $this->publishedAccount();
        $principal = User::factory()->role('principal')->create();
        $office = User::factory()->role('office')->create();

        $adjustment = app(FeeWaiverService::class)->request([
            'student_fee_account_id' => $account->id,
            'amount' => 1000,
            'reason' => 'Need based',
        ], $office);

        $approval = $adjustment->approvalRequest;
        $this->assertSame(ApprovalRequest::STATUS_PENDING_VERIFY, $approval->status);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Only management can approve fee waivers.');
        app(FeeWaiverService::class)->approve($approval->fresh(), $principal);
    }

    public function test_management_can_approve_routine_waiver_and_ledger_keeps_original_separate(): void
    {
        [$account, $accountant] = $this->publishedAccount();
        $principal = User::factory()->role('principal')->create();
        $management = User::factory()->role('management_1')->create();
        $waivers = app(FeeWaiverService::class);

        $adjustment = $waivers->request([
            'student_fee_account_id' => $account->id,
            'amount' => 2000,
            'reason' => 'Sibling concession',
            'type' => FeeAdjustment::TYPE_WAIVER,
        ], $accountant);

        $approval = $adjustment->approvalRequest;
        $waivers->recommend($approval->fresh(), $principal, 'Recommended');
        $waivers->approve($approval->fresh(), $management, 'Approved');

        $invoice = FeeInvoice::query()->where('student_fee_account_id', $account->id)->firstOrFail();
        $this->assertEquals(9000.0, (float) $invoice->original_amount);
        $this->assertEquals(2000.0, (float) $invoice->waived_amount);
        $this->assertEquals(7000.0, (float) $invoice->outstanding_amount);

        $ledger = app(FeeLedgerService::class)->studentLedger($account->student, $account->academic_session_id);
        $this->assertEquals(9000.0, $ledger['original']);
        $this->assertEquals(2000.0, $ledger['waived']);
        $this->assertSame(FeeAdjustment::STATUS_ACTIVE, $adjustment->fresh()->status);
    }

    public function test_management_2_can_approve_routine_waiver(): void
    {
        [$account, $accountant] = $this->publishedAccount();
        $principal = User::factory()->role('principal')->create();
        $management2 = User::factory()->role('management_2')->create();
        $waivers = app(FeeWaiverService::class);

        $adjustment = $waivers->request([
            'student_fee_account_id' => $account->id,
            'amount' => 500,
            'reason' => 'Special case',
        ], $accountant);

        $waivers->recommend($adjustment->approvalRequest->fresh(), $principal);
        $waivers->approve($adjustment->approvalRequest->fresh(), $management2);

        $this->assertSame(FeeAdjustment::STATUS_ACTIVE, $adjustment->fresh()->status);
    }

    public function test_rejected_waiver_does_not_change_fee_balance(): void
    {
        [$account, $accountant] = $this->publishedAccount();
        $management = User::factory()->role('management_1')->create();
        $waivers = app(FeeWaiverService::class);

        $adjustment = $waivers->request([
            'student_fee_account_id' => $account->id,
            'amount' => 1500,
            'reason' => 'Reject me',
        ], $accountant);

        $before = (float) FeeInvoice::query()->where('student_fee_account_id', $account->id)->value('outstanding_amount');
        $waivers->reject($adjustment->approvalRequest->fresh(), $management, 'Not eligible');
        $after = (float) FeeInvoice::query()->where('student_fee_account_id', $account->id)->value('outstanding_amount');

        $this->assertEquals($before, $after);
        $this->assertSame(FeeAdjustment::STATUS_REJECTED, $adjustment->fresh()->status);
    }

    public function test_principal_recommends_scholarship_but_cannot_approve(): void
    {
        [$account] = $this->publishedAccount();
        $principal = User::factory()->role('principal')->create();
        $waivers = app(FeeWaiverService::class);

        $adjustment = $waivers->request([
            'student_fee_account_id' => $account->id,
            'amount' => 1000,
            'reason' => 'Merit',
            'type' => FeeAdjustment::TYPE_SCHOLARSHIP,
        ], $principal);

        $this->assertSame(ApprovalRequest::TYPE_SCHOLARSHIP, $adjustment->approvalRequest->type);
        $this->assertSame(ApprovalRequest::STATUS_PENDING_APPROVAL, $adjustment->approvalRequest->status);

        $this->expectException(\RuntimeException::class);
        $waivers->approve($adjustment->approvalRequest->fresh(), $principal);
    }

    /**
     * @return array{0: StudentFeeAccount, 1: User}
     */
    private function publishedAccount(): array
    {
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();

        $accountant = User::factory()->role('accountant')->create();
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

        return [$student->fresh()->feeAccounts()->firstOrFail(), $accountant];
    }
}
