<?php

namespace Tests\Feature\Staff;

use App\Models\ApprovalRequest;
use App\Models\LeaveRequest;
use App\Models\Staff;
use App\Models\User;
use App\Services\Staff\LeaveService;
use App\Services\Staff\StaffService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class LeaveApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
        ]);
    }

    public function test_teacher_leave_approved_by_principal(): void
    {
        $office = User::factory()->role('office')->create();
        $principal = User::factory()->role('principal')->create();
        $management = User::factory()->role('management_1')->create();
        $teacher = User::factory()->role('teacher')->create();

        $staffService = app(StaffService::class);
        $leaveService = app(LeaveService::class);

        $staff = $staffService->createDraft([
            'first_name' => 'Tara',
            'designation' => 'Teacher',
        ], $office);
        $staff = $staffService->submitForVerify($staff, $office);
        $staff = $staffService->verify($staff, $principal);
        $staff = $staffService->approveAppointment($staff, $management);
        $staff->user_id = $teacher->id;
        $staff->save();

        $leave = $leaveService->apply($staff, 'casual', now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString(), 'Family', $teacher);

        $approval = ApprovalRequest::query()->findOrFail($leave->approval_request_id);
        $this->assertFalse($approval->payload['requires_management'] ?? false);

        $leaveService->approve($approval, $principal);

        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->fresh()->status);
    }

    public function test_principal_leave_requires_management_and_cannot_self_approve(): void
    {
        $office = User::factory()->role('office')->create();
        $principalUser = User::factory()->role('principal')->create();
        $management = User::factory()->role('management_1')->create();

        $staffService = app(StaffService::class);
        $leaveService = app(LeaveService::class);

        $principalStaff = Staff::query()->create([
            'employee_code' => 'EMP/'.now()->format('Y').'/00999',
            'first_name' => 'Principal',
            'designation' => 'Principal',
            'status' => Staff::STATUS_APPOINTED,
            'appointed_at' => now(),
            'user_id' => $principalUser->id,
            'created_by' => $office->id,
        ]);

        $leave = $leaveService->apply($principalStaff, 'casual', now()->addWeek()->toDateString(), now()->addWeek()->toDateString(), 'Conference', $principalUser);
        $approval = ApprovalRequest::query()->findOrFail($leave->approval_request_id);

        $this->assertTrue($approval->payload['requires_management']);

        $this->expectException(RuntimeException::class);
        $leaveService->approve($approval, $principalUser);
    }

    public function test_management_can_approve_principal_leave(): void
    {
        $office = User::factory()->role('office')->create();
        $principalUser = User::factory()->role('principal')->create();
        $management = User::factory()->role('management_1')->create();

        $leaveService = app(LeaveService::class);

        $principalStaff = Staff::query()->create([
            'employee_code' => 'EMP/'.now()->format('Y').'/00998',
            'first_name' => 'Principal',
            'designation' => 'Principal',
            'status' => Staff::STATUS_APPOINTED,
            'appointed_at' => now(),
            'user_id' => $principalUser->id,
            'created_by' => $office->id,
        ]);

        $leave = $leaveService->apply($principalStaff, 'casual', now()->addDays(10)->toDateString(), now()->addDays(11)->toDateString(), 'Visit', $office);
        $approval = ApprovalRequest::query()->findOrFail($leave->approval_request_id);

        $leaveService->approve($approval, $management);

        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->fresh()->status);
    }
}
