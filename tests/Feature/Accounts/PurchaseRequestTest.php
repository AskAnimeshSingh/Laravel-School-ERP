<?php

namespace Tests\Feature\Accounts;

use App\Models\ApprovalRequest;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\Accounts\PurchaseRequestService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestTest extends TestCase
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

    public function test_purchase_submit_recommend_approve_execute_po(): void
    {
        $office = User::factory()->role('office')->create();
        $principal = User::factory()->role('principal')->create();
        $mgmt = User::factory()->role('management_1')->create();
        $accountant = User::factory()->role('accountant')->create();

        $service = app(PurchaseRequestService::class);
        $purchase = $service->createDraft([
            'title' => 'Lab equipment',
            'estimated_amount' => 25000,
            'is_emergency' => false,
        ], $office);

        $purchase = $service->submit($purchase, $office);
        $approval = $purchase->approvalRequest()->firstOrFail();

        $this->assertTrue($approval->requires_dual_approval);
        $this->assertSame(ApprovalRequest::STATUS_PENDING_RECOMMEND, $approval->status);

        $service->recommend($approval->fresh(), $principal);
        $service->approve($approval->fresh(), $mgmt);

        $mgmt2 = User::factory()->role('management_2')->create();
        $service->approve($approval->fresh(), $mgmt2);

        $purchase = $purchase->fresh();
        $this->assertSame(PurchaseRequest::STATUS_APPROVED, $purchase->status);

        $executed = $service->execute($purchase, $accountant);
        $this->assertSame(PurchaseRequest::STATUS_EXECUTED, $executed->status);
        $this->assertNotNull($executed->po_number);
    }

    public function test_purchase_no_self_recommend(): void
    {
        $office = User::factory()->role('office')->create();
        $service = app(PurchaseRequestService::class);
        $purchase = $service->createDraft(['title' => 'Chairs', 'estimated_amount' => 3000], $office);
        $purchase = $service->submit($purchase, $office);
        $approval = $purchase->approvalRequest()->firstOrFail();

        $this->expectException(\RuntimeException::class);
        $service->recommend($approval, $office);
    }
}
