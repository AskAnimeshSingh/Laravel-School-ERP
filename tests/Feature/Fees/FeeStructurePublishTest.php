<?php

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\ApprovalRequest;
use App\Models\FeeHead;
use App\Models\FeePlan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeStructureService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeStructurePublishTest extends TestCase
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

    public function test_management_can_approve_and_publish_fee_structure(): void
    {
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();

        $accountant = User::factory()->role('accountant')->create();
        $management = User::factory()->role('management_1')->create();
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $headId = (int) FeeHead::query()->where('code', 'TUITION')->value('id');

        Student::factory()->create([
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
                'due_on' => now()->addMonth()->toDateString(),
                'items' => [['fee_head_id' => $headId, 'amount' => 9000]],
            ]],
        ], $accountant);

        $approval = $structures->submitForPublish($plan, $accountant);
        $this->assertSame(FeePlan::STATUS_PENDING_APPROVAL, $plan->fresh()->status);

        $structures->approveAndPublish($approval, $management);

        $this->assertSame(FeePlan::STATUS_PUBLISHED, $plan->fresh()->status);
        $this->assertSame(ApprovalRequest::STATUS_EXECUTED, $approval->fresh()->status);
        $this->assertDatabaseHas('student_fee_accounts', [
            'academic_session_id' => $sessionId,
            'fee_plan_id' => $plan->id,
        ]);
        $this->assertDatabaseHas('fee_invoices', [
            'academic_session_id' => $sessionId,
            'original_amount' => 9000,
        ]);
    }

    public function test_draft_plan_can_be_deleted_and_published_plan_can_be_archived(): void
    {
        $structures = app(FeeStructureService::class);
        $structures->ensureDefaultHeads();

        $accountant = User::factory()->role('accountant')->create();
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $headId = (int) FeeHead::query()->where('code', 'TUITION')->value('id');

        $draft = $structures->createDraft([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'name' => 'Disposable draft',
            'items' => [['fee_head_id' => $headId, 'amount' => 1000]],
            'instalments' => [[
                'name' => 'One',
                'due_on' => now()->addMonth()->toDateString(),
                'items' => [['fee_head_id' => $headId, 'amount' => 1000]],
            ]],
        ], $accountant);

        $this->actingAs($accountant)
            ->delete(route('fees.plans.destroy', $draft))
            ->assertRedirect(route('fees.plans.index'));

        $this->assertDatabaseMissing('fee_plans', ['id' => $draft->id]);

        $published = $structures->createDraft([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'name' => 'Publish then archive',
            'items' => [['fee_head_id' => $headId, 'amount' => 2000]],
            'instalments' => [[
                'name' => 'One',
                'due_on' => now()->addMonth()->toDateString(),
                'items' => [['fee_head_id' => $headId, 'amount' => 2000]],
            ]],
        ], $accountant);

        $management = User::factory()->role('management_1')->create();
        $structures->approveAndPublish($structures->submitForPublish($published, $accountant), $management);

        $this->actingAs($accountant)
            ->post(route('fees.plans.archive', $published->fresh()))
            ->assertRedirect();

        $this->assertSame(FeePlan::STATUS_ARCHIVED, $published->fresh()->status);
    }
}
