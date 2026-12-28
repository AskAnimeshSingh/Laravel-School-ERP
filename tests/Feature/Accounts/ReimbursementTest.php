<?php

namespace Tests\Feature\Accounts;

use App\Models\ApprovalRequest;
use App\Models\Reimbursement;
use App\Models\User;
use App\Services\Accounts\ReimbursementService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReimbursementTest extends TestCase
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

    public function test_claimant_cannot_approve_own_reimbursement(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $mgmt = User::factory()->role('management_1')->create();

        $service = app(ReimbursementService::class);
        $reimbursement = $service->request([
            'title' => 'Travel to district',
            'amount' => 800,
            'expense_date' => now()->toDateString(),
        ], $teacher);

        $approval = $reimbursement->approvalRequest()->firstOrFail();
        $principal = User::factory()->role('principal')->create();
        $service->recommend($approval->fresh(), $principal);

        $this->expectException(\RuntimeException::class);
        $service->approve($approval->fresh(), $teacher);
    }

    public function test_it_user_cannot_approve_reimbursement(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $it = User::factory()->role('it')->create();
        $principal = User::factory()->role('principal')->create();

        $service = app(ReimbursementService::class);
        $reimbursement = $service->request([
            'title' => 'Stationery',
            'amount' => 400,
            'expense_date' => now()->toDateString(),
        ], $teacher);

        $approval = $reimbursement->approvalRequest()->firstOrFail();
        $service->recommend($approval->fresh(), $principal);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Only management can approve reimbursements.');
        $service->approve($approval->fresh(), $it);
    }

    public function test_reimbursement_flow_recommend_approve_pay(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $principal = User::factory()->role('principal')->create();
        $mgmt = User::factory()->role('management_1')->create();
        $accountant = User::factory()->role('accountant')->create();

        $service = app(ReimbursementService::class);
        $reimbursement = $service->request([
            'title' => 'Workshop fees',
            'amount' => 1500,
            'expense_date' => now()->toDateString(),
        ], $teacher);

        $approval = $reimbursement->approvalRequest()->firstOrFail();
        $this->assertSame(ApprovalRequest::STATUS_PENDING_RECOMMEND, $approval->status);

        $service->recommend($approval->fresh(), $principal);
        $service->approve($approval->fresh(), $mgmt);

        // Accounts may only pay a claim that carries its bill.
        $reimbursement->forceFill(['bill_path' => 'uploads/reimbursements/bill.pdf'])->save();
        $reimbursement = $reimbursement->fresh();
        $this->assertSame(Reimbursement::STATUS_APPROVED, $reimbursement->status);

        $paid = $service->pay($reimbursement, $accountant, 'UPI-123');
        $this->assertSame(Reimbursement::STATUS_PAID, $paid->status);
        $this->assertNotNull($paid->voucher_no);
    }
}
