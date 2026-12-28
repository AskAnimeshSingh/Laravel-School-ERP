<?php

namespace Database\Seeders;

use App\Models\SidebarItem;
use Illuminate\Database\Seeder;

class SidebarItemsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['key' => 'dashboard', 'label_en' => 'Dashboard', 'label_hi' => 'डैशबोर्ड', 'icon' => 'home', 'route_name' => 'dashboard', 'permission_key' => 'dashboard.view', 'sort_order' => 10],
            ['key' => 'approvals', 'label_en' => 'Approvals', 'label_hi' => 'अनुमोदन', 'icon' => 'check', 'route_name' => 'approvals.index', 'permission_key' => 'approvals.act', 'sort_order' => 20],
            ['key' => 'students', 'label_en' => 'Students', 'label_hi' => 'विद्यार्थी', 'icon' => 'users', 'route_name' => 'students.index', 'permission_key' => 'students.view', 'sort_order' => 30],
            ['key' => 'enquiries', 'label_en' => 'Enquiries (leads)', 'label_hi' => 'पूछताछ (लीड)', 'icon' => 'inbox', 'route_name' => 'enquiries.index', 'permission_key' => 'admissions.view', 'sort_order' => 35],
            ['key' => 'attendance', 'label_en' => 'Attendance', 'label_hi' => 'उपस्थिति', 'icon' => 'calendar', 'route_name' => 'attendance.index', 'permission_key' => 'attendance.view', 'sort_order' => 40],
            ['key' => 'fees', 'label_en' => 'Fee Management', 'label_hi' => 'शुल्क प्रबंधन', 'icon' => 'rupee', 'route_name' => 'fees.index', 'permission_key' => 'fees.ledger.view', 'sort_order' => 50],
            ['key' => 'exams', 'label_en' => 'Exam Result System', 'label_hi' => 'परीक्षा परिणाम', 'icon' => 'book', 'route_name' => 'exams.index', 'permission_key' => 'exams.view', 'sort_order' => 60],
            ['key' => 'homework', 'label_en' => 'Homework', 'label_hi' => 'गृहकार्य', 'icon' => 'book', 'route_name' => 'homework.index', 'permission_key' => 'homework.manage', 'sort_order' => 62],
            ['key' => 'timetable', 'label_en' => 'Timetable', 'label_hi' => 'समय सारणी', 'icon' => 'calendar', 'route_name' => 'timetable.index', 'permission_key' => 'classes.view', 'sort_order' => 64],
            ['key' => 'claims', 'label_en' => 'Reimbursements', 'label_hi' => 'प्रतिपूर्ति', 'icon' => 'rupee', 'route_name' => 'accounts.reimbursements.index', 'permission_key' => 'accounts.reimburse.request', 'sort_order' => 92],
            ['key' => 'classes', 'label_en' => 'Class & Subject', 'label_hi' => 'कक्षा और विषय', 'icon' => 'layers', 'route_name' => 'classes.index', 'permission_key' => 'classes.view', 'sort_order' => 70],
            ['key' => 'staff', 'label_en' => 'Staff & Payroll', 'label_hi' => 'स्टाफ और वेतन', 'icon' => 'briefcase', 'route_name' => 'staff.index', 'permission_key' => 'staff.view', 'sort_order' => 80],
            ['key' => 'accounts', 'label_en' => 'Accounts', 'label_hi' => 'खाते', 'icon' => 'wallet', 'route_name' => 'accounts.index', 'permission_key' => 'accounts.view', 'sort_order' => 90],
            ['key' => 'communication', 'label_en' => 'Communication', 'label_hi' => 'संचार', 'icon' => 'bell', 'route_name' => 'communication.index', 'permission_key' => 'communication.view', 'sort_order' => 100],
            ['key' => 'certificates', 'label_en' => 'Certificates', 'label_hi' => 'प्रमाण पत्र', 'icon' => 'award', 'route_name' => 'certificates.index', 'permission_key' => 'certificates.view', 'sort_order' => 110],
            ['key' => 'holidays', 'label_en' => 'Holiday Calendar', 'label_hi' => 'अवकाश कैलेंडर', 'icon' => 'sun', 'route_name' => 'holidays.index', 'permission_key' => 'holidays.view', 'sort_order' => 120],
            ['key' => 'reports', 'label_en' => 'Reports', 'label_hi' => 'रिपोर्ट', 'icon' => 'chart', 'route_name' => 'reports.index', 'permission_key' => 'reports.academic|reports.financial|reports.hr', 'sort_order' => 130],
            ['key' => 'imports', 'label_en' => 'Import Center', 'label_hi' => 'आयात केंद्र', 'icon' => 'upload', 'route_name' => 'imports.index', 'permission_key' => 'imports.run', 'sort_order' => 135],
            ['key' => 'activity', 'label_en' => 'Activity Monitor', 'label_hi' => 'गतिविधि मॉनिटर', 'icon' => 'activity', 'route_name' => 'activity.index', 'permission_key' => 'activity.view', 'sort_order' => 140],
            ['key' => 'users', 'label_en' => 'User Permissions', 'label_hi' => 'उपयोगकर्ता अनुमति', 'icon' => 'shield', 'route_name' => 'users.index', 'permission_key' => 'users.manage', 'sort_order' => 150],
            ['key' => 'website', 'label_en' => 'Website CMS', 'label_hi' => 'वेबसाइट', 'icon' => 'layers', 'route_name' => 'admin.website.index', 'permission_key' => 'website.manage', 'sort_order' => 155],
            ['key' => 'settings', 'label_en' => 'Settings', 'label_hi' => 'सेटिंग्स', 'icon' => 'settings', 'route_name' => 'settings.edit', 'permission_key' => 'settings.identity', 'sort_order' => 160],
            ['key' => 'health', 'label_en' => 'Bug & Health Monitor', 'label_hi' => 'बग और स्वास्थ्य', 'icon' => 'heart', 'route_name' => 'health.index', 'permission_key' => 'health.view', 'sort_order' => 170],
        ];

        foreach ($items as $item) {
            SidebarItem::query()->updateOrCreate(
                ['key' => $item['key']],
                $item + ['is_active' => true, 'is_phase_gated' => false, 'parent_id' => null],
            );
        }
    }
}
