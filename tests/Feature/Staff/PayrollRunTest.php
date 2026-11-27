<?php

namespace Tests\Feature\Staff;

use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\SalaryStructure;
use App\Models\Staff;
use App\Models\User;
use App\Services\Staff\PayrollService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PayrollRunTest extends TestCase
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

    public function test_payroll_creates_payslips_for_appointed_staff_with_structure(): void
    {
        $accountant = User::factory()->role('accountant')->create();

        $staff = Staff::factory()->appointed()->create([
            'employee_code' => 'EMP/2026/00042',
            'first_name' => 'Pay',
            'last_name' => 'Test',
        ]);

        SalaryStructure::query()->create([
            'staff_id' => $staff->id,
            'basic' => 20000,
            'hra' => 4000,
            'allowances' => 1000,
            'deductions' => 500,
            'gross' => 25000,
            'net' => 24500,
            'status' => SalaryStructure::STATUS_ACTIVE,
            'effective_from' => now()->toDateString(),
            'created_by' => $accountant->id,
        ]);

        $run = app(PayrollService::class)->run(2026, 6, $accountant);

        $this->assertSame(PayrollRun::STATUS_PROCESSED, $run->status);
        $this->assertSame(1, $run->staff_count);

        $payslip = Payslip::query()->where('payroll_run_id', $run->id)->first();
        $this->assertNotNull($payslip);
        $this->assertNotNull($payslip->pdf_path);
        $this->assertTrue(File::exists(public_path($payslip->pdf_path)));
    }
}
