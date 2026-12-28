<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => 'management_1', 'name' => 'Management Authority 1', 'name_hi' => 'प्रबंधन प्राधिकरण 1', 'portal' => 'admin', 'level' => 1],
            ['code' => 'management_2', 'name' => 'Management Authority 2', 'name_hi' => 'प्रबंधन प्राधिकरण 2', 'portal' => 'admin', 'level' => 1],
            ['code' => 'principal', 'name' => 'Principal', 'name_hi' => 'प्रधानाचार्य', 'portal' => 'admin', 'level' => 10],
            ['code' => 'it', 'name' => 'IT Administrator', 'name_hi' => 'आईटी प्रशासक', 'portal' => 'admin', 'level' => 20],
            ['code' => 'accountant', 'name' => 'Accountant', 'name_hi' => 'लेखाकार', 'portal' => 'admin', 'level' => 30],
            ['code' => 'office', 'name' => 'Office Administrator', 'name_hi' => 'कार्यालय प्रशासक', 'portal' => 'admin', 'level' => 40],
            ['code' => 'teacher', 'name' => 'Teacher', 'name_hi' => 'शिक्षक', 'portal' => 'teacher', 'level' => 50],
            ['code' => 'parent', 'name' => 'Parent / Guardian', 'name_hi' => 'अभिभावक', 'portal' => 'parent', 'level' => 60],
            ['code' => 'student', 'name' => 'Student', 'name_hi' => 'विद्यार्थी', 'portal' => 'student', 'level' => 70],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['code' => $role['code']], $role + ['is_system' => true, 'is_active' => true]);
        }

        $permissions = [
            ['key' => 'dashboard.view', 'group' => 'dashboard', 'name' => 'View dashboard'],
            ['key' => 'students.view', 'group' => 'students', 'name' => 'View students'],
            ['key' => 'students.create', 'group' => 'students', 'name' => 'Create students'],
            ['key' => 'students.update', 'group' => 'students', 'name' => 'Update students'],
            ['key' => 'students.archive', 'group' => 'students', 'name' => 'Archive students'],
            ['key' => 'admissions.view', 'group' => 'admissions', 'name' => 'View admissions'],
            ['key' => 'admissions.create', 'group' => 'admissions', 'name' => 'Create enquiries'],
            ['key' => 'admissions.approve', 'group' => 'admissions', 'name' => 'Approve admissions'],
            ['key' => 'attendance.view', 'group' => 'attendance', 'name' => 'View attendance'],
            ['key' => 'attendance.mark', 'group' => 'attendance', 'name' => 'Mark attendance'],
            ['key' => 'attendance.mark_all', 'group' => 'attendance', 'name' => 'Mark all classes'],
            ['key' => 'attendance.correct.request', 'group' => 'attendance', 'name' => 'Request attendance correction'],
            ['key' => 'attendance.correct.approve', 'group' => 'attendance', 'name' => 'Approve attendance correction'],
            ['key' => 'fees.ledger.view', 'group' => 'fees', 'name' => 'View fee ledgers'],
            ['key' => 'fees.collect', 'group' => 'fees', 'name' => 'Collect fees'],
            ['key' => 'fees.structure.prepare', 'group' => 'fees', 'name' => 'Prepare fee structure'],
            ['key' => 'fees.structure.approve', 'group' => 'fees', 'name' => 'Approve fee structure'],
            ['key' => 'fees.waiver.request', 'group' => 'fees', 'name' => 'Request fee waiver'],
            ['key' => 'fees.waiver.verify', 'group' => 'fees', 'name' => 'Verify fee waiver'],
            ['key' => 'fees.waiver.recommend', 'group' => 'fees', 'name' => 'Recommend fee waiver'],
            ['key' => 'fees.waiver.approve', 'group' => 'fees', 'name' => 'Approve fee waiver'],
            ['key' => 'fees.refund.request', 'group' => 'fees', 'name' => 'Request refund'],
            ['key' => 'fees.refund.verify', 'group' => 'fees', 'name' => 'Verify refund'],
            ['key' => 'fees.refund.approve', 'group' => 'fees', 'name' => 'Approve refund'],
            ['key' => 'fees.refund.execute', 'group' => 'fees', 'name' => 'Execute refund'],
            ['key' => 'exams.view', 'group' => 'exams', 'name' => 'View exams'],
            ['key' => 'exams.manage', 'group' => 'exams', 'name' => 'Manage examinations'],
            ['key' => 'exams.marks', 'group' => 'exams', 'name' => 'Enter and approve marks'],
            ['key' => 'exams.publish', 'group' => 'exams', 'name' => 'Publish examination results'],
            ['key' => 'homework.manage', 'group' => 'academic', 'name' => 'Manage homework'],
            ['key' => 'timetable.manage', 'group' => 'academic', 'name' => 'Manage timetables'],
            ['key' => 'classes.view', 'group' => 'classes', 'name' => 'View classes'],
            ['key' => 'classes.manage', 'group' => 'classes', 'name' => 'Manage classes'],
            ['key' => 'staff.view', 'group' => 'staff', 'name' => 'View staff'],
            ['key' => 'staff.manage', 'group' => 'staff', 'name' => 'Manage staff records'],
            ['key' => 'staff.appoint.verify', 'group' => 'staff', 'name' => 'Verify staff appointments'],
            ['key' => 'staff.appoint.approve', 'group' => 'staff', 'name' => 'Approve staff appointments'],
            ['key' => 'staff.attendance.mark', 'group' => 'staff', 'name' => 'Mark staff attendance'],
            ['key' => 'staff.leave.request', 'group' => 'staff', 'name' => 'Request staff leave'],
            ['key' => 'staff.leave.approve', 'group' => 'staff', 'name' => 'Approve staff leave'],
            ['key' => 'salary.manage', 'group' => 'staff', 'name' => 'Manage salary structures'],
            ['key' => 'salary.revise.approve', 'group' => 'staff', 'name' => 'Approve salary revisions'],
            ['key' => 'payroll.run', 'group' => 'staff', 'name' => 'Run payroll'],
            ['key' => 'reports.hr', 'group' => 'reports', 'name' => 'HR reports'],
            ['key' => 'accounts.view', 'group' => 'accounts', 'name' => 'View accounts'],
            ['key' => 'accounts.reimburse.request', 'group' => 'accounts', 'name' => 'Request reimbursement'],
            ['key' => 'accounts.reimburse.approve', 'group' => 'accounts', 'name' => 'Recommend reimbursement'],
            ['key' => 'accounts.purchase.request', 'group' => 'accounts', 'name' => 'Request purchase'],
            ['key' => 'accounts.purchase.approve', 'group' => 'accounts', 'name' => 'Recommend purchase'],
            ['key' => 'accounts.expense.manage', 'group' => 'accounts', 'name' => 'Manage expenses & payouts'],
            ['key' => 'communication.view', 'group' => 'communication', 'name' => 'View communication'],
            ['key' => 'communication.templates', 'group' => 'communication', 'name' => 'Manage notification templates'],
            ['key' => 'communication.dispatch.view', 'group' => 'communication', 'name' => 'View message dispatches'],
            ['key' => 'communication.dispatch.retry', 'group' => 'communication', 'name' => 'Retry failed dispatches'],
            ['key' => 'communication.notice.manage', 'group' => 'communication', 'name' => 'Manage notices'],
            ['key' => 'communication.complaint.manage', 'group' => 'communication', 'name' => 'Manage complaints'],
            ['key' => 'communication.alerts.manage', 'group' => 'communication', 'name' => 'Manage alert rules'],
            ['key' => 'certificates.view', 'group' => 'certificates', 'name' => 'View certificates'],
            ['key' => 'certificates.issue', 'group' => 'certificates', 'name' => 'Issue certificates'],
            ['key' => 'certificates.cancel', 'group' => 'certificates', 'name' => 'Cancel certificates'],
            ['key' => 'reports.academic', 'group' => 'reports', 'name' => 'Academic reports'],
            ['key' => 'reports.financial', 'group' => 'reports', 'name' => 'Financial reports'],
            ['key' => 'imports.run', 'group' => 'imports', 'name' => 'Run CSV imports'],
            ['key' => 'imports.commit', 'group' => 'imports', 'name' => 'Commit CSV imports'],
            ['key' => 'approvals.act', 'group' => 'approvals', 'name' => 'Act on approvals'],
            ['key' => 'activity.view', 'group' => 'audit', 'name' => 'View activity'],
            ['key' => 'audit.view', 'group' => 'audit', 'name' => 'View audit logs'],
            ['key' => 'users.manage', 'group' => 'users', 'name' => 'Manage users'],
            ['key' => 'permissions.manage', 'group' => 'users', 'name' => 'Manage permissions'],
            ['key' => 'settings.identity', 'group' => 'settings', 'name' => 'Edit school identity'],
            ['key' => 'settings.smtp', 'group' => 'settings', 'name' => 'Edit SMTP'],
            ['key' => 'settings.sidebar', 'group' => 'settings', 'name' => 'Rename sidebar'],
            ['key' => 'settings.dashboard', 'group' => 'settings', 'name' => 'Configure dashboards'],
            ['key' => 'health.view', 'group' => 'system', 'name' => 'View health/bugs'],
            ['key' => 'holidays.view', 'group' => 'calendar', 'name' => 'View holidays'],
            ['key' => 'holidays.manage', 'group' => 'calendar', 'name' => 'Manage holidays'],
            ['key' => 'website.manage', 'group' => 'website', 'name' => 'Manage public website'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['key' => $permission['key']], $permission);
        }

        $all = Permission::query()->pluck('id', 'key');

        $map = [
            'principal' => [
                'dashboard.view', 'students.view', 'students.create', 'students.update', 'students.archive',
                'admissions.view', 'admissions.create', 'admissions.approve',
                'attendance.view', 'attendance.mark', 'attendance.mark_all', 'attendance.correct.request', 'attendance.correct.approve',
                'fees.ledger.view', 'fees.waiver.request', 'fees.waiver.recommend',
                'exams.view', 'exams.manage', 'exams.marks', 'exams.publish', 'homework.manage', 'timetable.manage',
                'classes.view', 'classes.manage', 'staff.view', 'staff.manage', 'staff.appoint.verify',
                'staff.attendance.mark', 'staff.leave.request', 'staff.leave.approve', 'salary.manage',
                'reports.hr', 'communication.view', 'communication.notice.manage', 'communication.complaint.manage',
                'certificates.view', 'certificates.issue', 'certificates.cancel', 'reports.academic', 'imports.run', 'approvals.act', 'activity.view', 'holidays.view', 'holidays.manage',
                'accounts.view', 'accounts.reimburse.request', 'accounts.reimburse.approve', 'accounts.purchase.request',
                'website.manage',
            ],
            'it' => [
                'dashboard.view', 'students.view', 'classes.view', 'classes.manage', 'users.manage', 'staff.view',
                'settings.smtp', 'settings.sidebar', 'settings.dashboard', 'activity.view', 'health.view', 'holidays.view', 'holidays.manage',
                'communication.view', 'communication.templates', 'communication.dispatch.view', 'communication.dispatch.retry', 'communication.alerts.manage',
                'reports.academic', 'reports.financial', 'imports.run', 'imports.commit', 'website.manage',
            ],
            'accountant' => [
                'dashboard.view', 'students.view', 'fees.ledger.view', 'fees.collect', 'fees.structure.prepare',
                'fees.waiver.request', 'fees.waiver.verify', 'fees.refund.request', 'fees.refund.verify', 'fees.refund.execute',
                'accounts.view', 'accounts.expense.manage', 'reports.financial', 'imports.run', 'approvals.act', 'communication.view',
                'payroll.run', 'salary.manage', 'staff.view', 'reports.hr',
            ],
            'office' => [
                'dashboard.view', 'students.view', 'students.create', 'students.update', 'students.archive',
                'admissions.view', 'admissions.create', 'certificates.view', 'certificates.issue', 'certificates.cancel', 'communication.view', 'communication.notice.manage', 'communication.complaint.manage',
                'classes.view', 'holidays.view', 'holidays.manage', 'fees.waiver.request', 'homework.manage', 'accounts.purchase.request',
                'staff.view', 'staff.manage', 'staff.leave.request', 'imports.run', 'website.manage',
            ],
            'teacher' => [
                'dashboard.view', 'students.view', 'attendance.view', 'attendance.mark', 'attendance.correct.request',
                'exams.view', 'exams.marks', 'homework.manage', 'classes.view', 'holidays.view', 'accounts.reimburse.request',
                'staff.leave.request', 'staff.view', 'communication.view',
            ],
            'parent' => [
                'dashboard.view', 'fees.ledger.view', 'attendance.view', 'exams.view', 'communication.view', 'holidays.view',
            ],
            'student' => [
                'dashboard.view', 'attendance.view', 'exams.view', 'holidays.view',
            ],
        ];

        foreach ($map as $roleCode => $keys) {
            $role = Role::query()->where('code', $roleCode)->first();
            if (! $role) {
                continue;
            }

            $ids = collect($keys)->map(fn (string $key) => $all[$key] ?? null)->filter()->values()->all();
            // Keep whatever an administrator has since set on the role screen.
            if ($role->permissions()->doesntExist()) {
                $role->permissions()->sync($ids);
            }
        }
    }
}
