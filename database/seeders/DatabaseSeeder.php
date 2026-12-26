<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SidebarItemsSeeder::class,
            SettingsSeeder::class,
            WebsiteContentSeeder::class,
            AcademicStructureSeeder::class,
            DemoUsersSeeder::class,
            AttendanceDemoSeeder::class,
            FeesDemoSeeder::class,
            ExamsDemoSeeder::class,
            StaffDemoSeeder::class,
            CommunicationDemoSeeder::class,
            ReportsDemoSeeder::class,
            HolidaysDemoSeeder::class,
        ]);
    }
}
