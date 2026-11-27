<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\FeeHead;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeEstimateService;
use App\Services\FeeStructureService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeEstimateTest extends TestCase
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

    public function test_estimate_splits_fixed_and_optional_heads(): void
    {
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();

        $accountant = User::factory()->role('accountant')->create();
        $management = User::factory()->role('management_1')->create();
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');

        $tuition = (int) FeeHead::query()->where('code', 'TUITION')->value('id');
        $admission = (int) FeeHead::query()->where('code', 'ADMISSION')->value('id');
        $transport = (int) FeeHead::query()->where('code', 'TRANSPORT')->value('id');

        $plan = $structures->createDraft([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'name' => 'Nursery estimate plan',
            'items' => [
                ['fee_head_id' => $admission, 'amount' => 5000, 'is_optional' => false, 'is_one_time' => true],
                ['fee_head_id' => $tuition, 'amount' => 9000, 'is_optional' => false, 'is_one_time' => false],
                ['fee_head_id' => $transport, 'amount' => 6000, 'is_optional' => true, 'is_one_time' => false],
            ],
            'instalments' => [[
                'name' => 'Apr',
                'due_on' => now()->addMonth()->toDateString(),
                'items' => [
                    ['fee_head_id' => $admission, 'amount' => 5000],
                    ['fee_head_id' => $tuition, 'amount' => 9000],
                    ['fee_head_id' => $transport, 'amount' => 6000],
                ],
            ]],
        ], $accountant);

        $approval = $structures->submitForPublish($plan, $accountant);
        $structures->approveAndPublish($approval, $management);

        $estimate = app(FeeEstimateService::class)->forClassAndSession($classId, $sessionId);

        $this->assertTrue($estimate['available']);
        $this->assertSame(14000.0, $estimate['fixed_year_total']);
        $this->assertSame(5000.0, $estimate['one_time_total']);
        $this->assertSame(6000.0, $estimate['optional_total']);
        $this->assertSame(20000.0, $estimate['estimated_payable_with_all_optional']);

        $office = User::factory()->role('office')->create();
        $this->actingAs($office)
            ->get(route('fees.estimate', [
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
            ]))
            ->assertOk()
            ->assertSee('Year fee estimate')
            ->assertSee('Transport');
    }

    public function test_direct_admission_creates_fee_account_without_optional_unless_selected(): void
    {
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();

        $accountant = User::factory()->role('accountant')->create();
        $management = User::factory()->role('management_1')->create();
        $office = User::factory()->role('office')->create();
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $class = SchoolClass::query()->where('code', 'NUR')->firstOrFail();
        $tuition = (int) FeeHead::query()->where('code', 'TUITION')->value('id');
        $transport = (int) FeeHead::query()->where('code', 'TRANSPORT')->value('id');

        $plan = $structures->createDraft([
            'academic_session_id' => $sessionId,
            'school_class_id' => $class->id,
            'name' => 'Direct admit plan',
            'items' => [
                ['fee_head_id' => $tuition, 'amount' => 3000, 'is_optional' => false, 'is_one_time' => false],
                ['fee_head_id' => $transport, 'amount' => 1000, 'is_optional' => true, 'is_one_time' => false],
            ],
            'instalments' => [[
                'name' => 'Term 1',
                'due_on' => now()->addMonth()->toDateString(),
                'items' => [
                    ['fee_head_id' => $tuition, 'amount' => 3000],
                    ['fee_head_id' => $transport, 'amount' => 1000],
                ],
            ]],
        ], $accountant);
        $structures->approveAndPublish($structures->submitForPublish($plan, $accountant), $management);

        $this->actingAs($office)
            ->post(route('students.store'), [
                'first_name' => 'Fee',
                'last_name' => 'Kid',
                'date_of_birth' => '2019-01-15',
                'gender' => 'male',
                'academic_session_id' => $sessionId,
                'school_class_id' => $class->id,
                'guardian_name' => 'Parent',
                'guardian_mobile' => '9876501234',
                'guardian_relation' => 'father',
                'emergency_contact_name' => 'Parent',
                'emergency_contact_mobile' => '9876501234',
                'emergency_contact_relation' => 'father',
                'address' => 'Test address',
            ])
            ->assertRedirect();

        $student = Student::query()->firstOrFail();
        $this->assertDatabaseHas('student_fee_accounts', [
            'student_id' => $student->id,
            'fee_plan_id' => $plan->id,
        ]);
        $this->assertDatabaseHas('fee_invoices', [
            'student_id' => $student->id,
            'original_amount' => 3000,
        ]);
        $this->assertDatabaseMissing('fee_invoice_items', [
            'fee_head_id' => $transport,
        ]);
    }
}
