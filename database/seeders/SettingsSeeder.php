<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\DashboardWidget;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);

        $settings->setMany('identity', [
            'name_en' => 'Maharani Avantibai Poorv Madhyamik Vidyalaya',
            'name_hi' => 'महारानी अवंतीबाई पूर्व माध्यमिक विद्यालय',
            'short_name' => 'MAPMV',
            'address' => 'Ramnagar, Chitrakoot, Uttar Pradesh',
            'phone' => '',
            'email' => '',
            'logo_path' => null,
        ]);

        $settings->setMany('smtp', [
            'host' => '',
            'port' => 587,
            'encryption' => 'tls',
            'username' => '',
            'from_name' => 'MAPMV School ERP',
            'from_address' => 'noreply@school.local',
        ]);

        $settings->setMany('locale', [
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'date_format' => 'd-m-Y',
            'default_language' => 'en',
        ]);

        $settings->setMany('sms', [
            'enabled' => false,
            'provider' => 'log',
            'sender_id' => 'MAPMVS',
        ]);

        $settings->setMany('email', [
            'enabled' => true,
        ]);

        $settings->setMany('whatsapp', [
            'enabled' => false,
            'status' => 'NOT LINKED',
            'bridge_url' => '',
        ]);

        $settings->setMany('finance', [
            'dual_approval_threshold' => 10000,
        ]);

        AcademicSession::query()->updateOrCreate(
            ['name' => '2025-26'],
            [
                'name_hi' => '2025-26',
                'starts_on' => '2025-04-01',
                'ends_on' => '2026-03-31',
                'is_current' => true,
                'status' => 'active',
            ],
        );

        $widgets = [
            ['key' => 'kpi.students', 'name' => 'Total Students', 'permission_key' => 'dashboard.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'office', 'it'], 'sort_order' => 10],
            ['key' => 'kpi.staff', 'name' => 'Total Staff', 'permission_key' => 'staff.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'it'], 'sort_order' => 20],
            ['key' => 'kpi.tasks', 'name' => 'Today Tasks', 'permission_key' => 'dashboard.view', 'default_roles' => [], 'sort_order' => 30],
            ['key' => 'kpi.collection_today', 'name' => 'Total Collection', 'permission_key' => 'fees.ledger.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'accountant'], 'sort_order' => 40],
            ['key' => 'kpi.dues', 'name' => 'Fees Pending', 'permission_key' => 'fees.ledger.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'accountant'], 'sort_order' => 50],
            ['key' => 'accounts.pending_payouts', 'name' => 'Pending Payouts', 'permission_key' => 'accounts.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'accountant'], 'sort_order' => 55],
            ['key' => 'fees.collection_modes', 'name' => 'Collection Modes', 'permission_key' => 'fees.collect', 'default_roles' => ['management_1', 'management_2', 'accountant'], 'sort_order' => 60],
            ['key' => 'attendance.students_today', 'name' => 'Student Attendance', 'permission_key' => 'attendance.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'teacher'], 'sort_order' => 70],
            ['key' => 'activity.feed', 'name' => 'Activity Feed', 'permission_key' => 'activity.view', 'default_roles' => ['management_1', 'management_2', 'principal', 'it'], 'sort_order' => 80],
        ];

        foreach ($widgets as $widget) {
            DashboardWidget::query()->updateOrCreate(
                ['key' => $widget['key']],
                $widget + ['is_active' => true],
            );
        }
    }
}
