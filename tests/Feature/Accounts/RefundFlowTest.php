<?php

namespace Tests\Feature\Accounts;

use App\Models\ApprovalRequest;
use App\Models\FeePayment;
use App\Models\Refund;
use App\Models\User;
use App\Services\FeeRefundService;
use App\Services\SettingsService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PostsFeePayments;
use Tests\TestCase;

class RefundFlowTest extends TestCase
{
    use PostsFeePayments;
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

    public function test_dual_approval_from_threshold_before_execute(): void
    {
        $accountant = User::factory()->role('accountant')->create();
        $mgmt1 = User::factory()->role('management_1')->create();
        $mgmt2 = User::factory()->role('management_2')->create();
        app(SettingsService::class)->set('finance', 'dual_approval_threshold', 500);
        $payment = $this->postedPayment($accountant);

        $refunds = app(FeeRefundService::class);
        $approval = $refunds->request([
            'fee_payment_id' => $payment->id,
            'amount' => 600,
            'reason' => 'Above threshold',
        ], $accountant);

        $this->assertTrue($approval->requires_dual_approval);
        $this->assertDatabaseHas('refunds', ['fee_payment_id' => $payment->id, 'status' => Refund::STATUS_PENDING]);

        $refunds->approve($approval->fresh(), $mgmt1);
        $this->assertSame(ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL, $approval->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $refunds->execute($approval->fresh(), $accountant, 'REF-X');
    }

    public function test_execute_once_and_preserves_payment(): void
    {
        $accountant = User::factory()->role('accountant')->create();
        $mgmt = User::factory()->role('management_1')->create();
        $payment = $this->postedPayment($accountant);
        $originalAmount = (float) $payment->amount;

        $refunds = app(FeeRefundService::class);
        $approval = $refunds->request([
            'fee_payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'Duplicate',
        ], $accountant);

        $refunds->approve($approval->fresh(), $mgmt);
        $refunds->execute($approval->fresh(), $accountant, 'REF-1');

        $refund = Refund::query()->where('fee_payment_id', $payment->id)->first();
        $this->assertNotNull($refund?->refund_receipt_no);
        $this->assertSame(Refund::STATUS_EXECUTED, $refund?->status);
        $this->assertEquals($originalAmount, (float) $payment->fresh()->amount);
        $this->assertSame(FeePayment::STATUS_POSTED, $payment->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $refunds->execute($approval->fresh(), $accountant, 'REF-2');
    }

    public function test_no_self_approval_on_refund(): void
    {
        $accountant = User::factory()->role('accountant')->create();
        $payment = $this->postedPayment($accountant);

        $approval = app(FeeRefundService::class)->request([
            'fee_payment_id' => $payment->id,
            'amount' => 100,
            'reason' => 'Test',
        ], $accountant);

        $this->expectException(\RuntimeException::class);
        app(FeeRefundService::class)->approve($approval->fresh(), $accountant);
    }
}
