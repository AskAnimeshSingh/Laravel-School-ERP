<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\DailyCashClosing;
use App\Models\FeeHead;
use App\Models\FeePayment;
use App\Models\FeeReceipt;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Models\User;
use App\Services\FeeCollectionService;
use App\Services\FeeLedgerService;
use App\Services\FeeStructureService;
use App\Support\Money;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeCollectionTest extends TestCase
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

    public function test_accountant_can_collect_partial_payment_and_issue_receipt(): void
    {
        [$account, $accountant] = $this->publishedAccount();

        $payment = app(FeeCollectionService::class)->collect([
            'student_fee_account_id' => $account->id,
            'amount' => 3000,
            'mode' => FeePayment::MODE_CASH,
            'paid_on' => now()->toDateString(),
        ], $accountant);

        $this->assertSame(FeePayment::STATUS_POSTED, $payment->status);
        $this->assertNotNull($payment->receipt);
        $this->assertStringStartsWith('RCP/', $payment->receipt->receipt_no);

        $ledger = app(FeeLedgerService::class)->studentLedger($account->student, $account->academic_session_id);
        $this->assertEquals(3000.0, $ledger['paid']);
        $this->assertEquals(6000.0, $ledger['outstanding']);
        $this->assertSame(Money::format(9000), $ledger['formatted']['original']);
    }

    public function test_daily_cash_closing_reconciles_with_receipts(): void
    {
        [$account, $accountant] = $this->publishedAccount();
        $collector = app(FeeCollectionService::class);

        $collector->collect([
            'student_fee_account_id' => $account->id,
            'amount' => 1000,
            'mode' => FeePayment::MODE_CASH,
            'paid_on' => now()->toDateString(),
        ], $accountant);

        $collector->collect([
            'student_fee_account_id' => $account->id,
            'amount' => 500,
            'mode' => FeePayment::MODE_UPI,
            'paid_on' => now()->toDateString(),
            'reference_no' => 'UPI123',
        ], $accountant);

        $summary = $collector->collectionSummaryForDate(now());
        $closing = $collector->closeDay(now(), $accountant);

        $this->assertEquals(1500.0, $summary['total']);
        $this->assertEquals(2, $summary['receipt_count']);
        $this->assertEquals(1500.0, (float) $closing->grand_total);
        $this->assertEquals(FeeReceipt::query()->where('is_reversed', false)->count(), $closing->receipt_count);
        $this->assertInstanceOf(DailyCashClosing::class, $closing);
    }

    public function test_teacher_cannot_open_fee_reports(): void
    {
        $teacher = User::factory()->role('teacher')->create();

        $this->actingAs($teacher)
            ->get(route('fees.reports.index'))
            ->assertForbidden();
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
