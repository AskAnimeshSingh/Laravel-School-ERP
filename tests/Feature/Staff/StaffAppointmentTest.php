<?php

namespace Tests\Feature\Staff;

use App\Models\LeaveBalance;
use App\Models\Staff;
use App\Models\User;
use App\Services\Staff\StaffService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StaffAppointmentTest extends TestCase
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

    public function test_office_create_principal_verify_management_approve_works(): void
    {
        $office = User::factory()->role('office')->create();
        $principal = User::factory()->role('principal')->create();
        $management = User::factory()->role('management_1')->create();

        $service = app(StaffService::class);

        $staff = $service->createDraft([
            'first_name' => 'Anita',
            'last_name' => 'Singh',
            'designation' => 'Teacher',
            'department' => 'Academic',
        ], $office);

        $this->assertSame(Staff::STATUS_DRAFT, $staff->status);
        $this->assertStringStartsWith('EMP/', $staff->employee_code);

        $staff = $service->submitForVerify($staff, $office);
        $this->assertSame(Staff::STATUS_PENDING_VERIFY, $staff->status);

        $staff = $service->verify($staff, $principal);
        $this->assertSame(Staff::STATUS_PENDING_APPROVAL, $staff->status);

        $staff = $service->approveAppointment($staff, $management);
        $this->assertSame(Staff::STATUS_APPOINTED, $staff->status);
        $this->assertNotNull($staff->appointed_at);

        $this->assertSame(2, LeaveBalance::query()->where('staff_id', $staff->id)->count());
    }

    public function test_principal_cannot_final_approve_appointment_alone(): void
    {
        $office = User::factory()->role('office')->create();
        $principal = User::factory()->role('principal')->create();

        $service = app(StaffService::class);

        $staff = $service->createDraft(['first_name' => 'Bob', 'designation' => 'Clerk'], $office);
        $staff = $service->submitForVerify($staff, $office);
        $staff = $service->verify($staff, $principal);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only management can finally approve');

        $service->approveAppointment($staff, $principal);
    }
}
