<?php

namespace Database\Seeders;

use App\Models\LeaveBalance;
use App\Models\SalaryStructure;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffDemoSeeder extends Seeder
{
    public function run(): void
    {
        $teacherUser = User::query()->where('email', 'teacher@school.test')->first();
        $year = (int) now('Asia/Kolkata')->format('Y');

        $appointed = [
            [
                'first_name' => 'Meena',
                'last_name' => 'Sharma',
                'designation' => 'Teacher',
                'department' => 'Academic',
                'user_id' => $teacherUser?->id,
            ],
            [
                'first_name' => 'Ravi',
                'last_name' => 'Verma',
                'designation' => 'Teacher',
                'department' => 'Academic',
            ],
        ];

        foreach ($appointed as $index => $row) {
            $code = sprintf('EMP/%s/%05d', $year, 100 + $index);

            $staff = Staff::query()->firstOrCreate(
                ['employee_code' => $code],
                $row + [
                    'phone' => '987650000'.$index,
                    'email' => strtolower($row['first_name']).'@staff.school.test',
                    'employment_type' => 'permanent',
                    'status' => Staff::STATUS_APPOINTED,
                    'appointed_at' => now(),
                    'joining_date' => now()->subMonths(6)->toDateString(),
                ],
            );

            foreach ([LeaveBalance::TYPE_CASUAL => 12, LeaveBalance::TYPE_SICK => 6] as $type => $allocated) {
                LeaveBalance::query()->firstOrCreate(
                    ['staff_id' => $staff->id, 'year' => $year, 'leave_type' => $type],
                    ['allocated' => $allocated, 'used' => 0],
                );
            }

            if (! $staff->activeSalaryStructure) {
                SalaryStructure::query()->create([
                    'staff_id' => $staff->id,
                    'basic' => 25000,
                    'hra' => 5000,
                    'allowances' => 2000,
                    'deductions' => 1000,
                    'gross' => 32000,
                    'net' => 31000,
                    'status' => SalaryStructure::STATUS_ACTIVE,
                    'effective_from' => now()->subMonths(3)->toDateString(),
                ]);
            }
        }

        Staff::query()->firstOrCreate(
            ['employee_code' => sprintf('EMP/%s/%05d', $year, 999)],
            [
                'first_name' => 'Draft',
                'last_name' => 'Candidate',
                'designation' => 'Office Assistant',
                'department' => 'Administration',
                'status' => Staff::STATUS_DRAFT,
                'employment_type' => 'permanent',
            ],
        );
    }
}
