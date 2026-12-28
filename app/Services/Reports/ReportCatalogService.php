<?php

namespace App\Services\Reports;

use App\Models\ReportDefinition;
use App\Models\User;
use Illuminate\Support\Collection;

class ReportCatalogService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function defaultDefinitions(): array
    {
        return [
            ['key' => 'academic.student_register', 'module' => 'academic', 'name' => 'Student register', 'name_hi' => 'विद्यार्थी रजिस्टर', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 5],
            ['key' => 'academic.admissions', 'module' => 'academic', 'name' => 'Admissions', 'name_hi' => 'प्रवेश रिपोर्ट', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 12],
            ['key' => 'academic.withdrawals', 'module' => 'academic', 'name' => 'Withdrawals', 'name_hi' => 'निकासी रिपोर्ट', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 14],
            ['key' => 'academic.promotions', 'module' => 'academic', 'name' => 'Promotion history', 'name_hi' => 'प्रोन्नति रिपोर्ट', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 16],
            ['key' => 'attendance.corrections', 'module' => 'attendance', 'name' => 'Attendance correction history', 'name_hi' => 'उपस्थिति सुधार इतिहास', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 85],
            ['key' => 'academic.report_cards', 'module' => 'academic', 'name' => 'Report card history', 'name_hi' => 'रिपोर्ट कार्ड इतिहास', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 75],
            ['key' => 'fees.collection_cash', 'module' => 'fees', 'name' => 'Cash collection', 'name_hi' => 'नकद संग्रह', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 131],
            ['key' => 'fees.collection_upi', 'module' => 'fees', 'name' => 'UPI collection', 'name_hi' => 'UPI संग्रह', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 132],
            ['key' => 'fees.collection_class', 'module' => 'fees', 'name' => 'Class-wise collection', 'name_hi' => 'कक्षावार संग्रह', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 133],
            ['key' => 'fees.student_ledger', 'module' => 'fees', 'name' => 'Student ledger summary', 'name_hi' => 'विद्यार्थी खाता', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 134],
            ['key' => 'fees.scholarships', 'module' => 'fees', 'name' => 'Scholarship report', 'name_hi' => 'छात्रवृत्ति रिपोर्ट', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 141],
            ['key' => 'fees.cash_closing', 'module' => 'fees', 'name' => 'Daily cash closing and reconciliation', 'name_hi' => 'दैनिक नकद मिलान', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 160],
            ['key' => 'management.approvals_pending', 'module' => 'management', 'name' => 'Pending approvals', 'name_hi' => 'लंबित अनुमोदन', 'permission_key' => 'reports.financial', 'category' => 'management', 'sort_order' => 500],
            ['key' => 'management.approvals_decided', 'module' => 'management', 'name' => 'Approved and rejected requests', 'name_hi' => 'निर्णय इतिहास', 'permission_key' => 'reports.financial', 'category' => 'management', 'sort_order' => 510],
            ['key' => 'management.audit_log', 'module' => 'management', 'name' => 'Audit log and user activity', 'name_hi' => 'ऑडिट लॉग', 'permission_key' => 'audit.view', 'category' => 'management', 'sort_order' => 520],
            ['key' => 'management.export_history', 'module' => 'management', 'name' => 'Data export history', 'name_hi' => 'डेटा निर्यात इतिहास', 'permission_key' => 'audit.view', 'category' => 'management', 'sort_order' => 530],
            ['key' => 'academic.student_strength', 'module' => 'academic', 'name' => 'Student strength by class', 'name_hi' => 'कक्षानुसार विद्यार्थी संख्या', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 10],
            ['key' => 'academic.attendance_summary', 'module' => 'academic', 'name' => 'Attendance summary', 'name_hi' => 'उपस्थिति सारांश', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 20],
            ['key' => 'academic.attendance_daily', 'module' => 'academic', 'name' => 'Daily attendance register', 'name_hi' => 'दैनिक उपस्थिति रजिस्टर', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 30],
            ['key' => 'academic.enrollment_pipeline', 'module' => 'academic', 'name' => 'Enquiry & admission pipeline', 'name_hi' => 'पूछताछ व प्रवेश पाइपलाइन', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 40],
            ['key' => 'academic.homework_status', 'module' => 'academic', 'name' => 'Homework submission status', 'name_hi' => 'गृहकार्य स्थिति', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 50],
            ['key' => 'academic.timetable_coverage', 'module' => 'academic', 'name' => 'Timetable coverage', 'name_hi' => 'समय सारिणी कवरेज', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 60],
            ['key' => 'academic.exam_results', 'module' => 'academic', 'name' => 'Examination results summary', 'name_hi' => 'परीक्षा परिणाम सारांश', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 70],
            ['key' => 'attendance.section_wise', 'module' => 'attendance', 'name' => 'Section-wise attendance %', 'name_hi' => 'अनुभागवार उपस्थिति', 'permission_key' => 'reports.academic', 'category' => 'academic', 'sort_order' => 80],
            ['key' => 'fees.collection_trend', 'module' => 'fees', 'name' => 'Fee collection trend', 'name_hi' => 'शुल्क संग्रह प्रवृत्ति', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 100],
            ['key' => 'fees.defaulters', 'module' => 'fees', 'name' => 'Fee defaulters list', 'name_hi' => 'शुल्क बकाया सूची', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 110],
            ['key' => 'fees.dues_aging', 'module' => 'fees', 'name' => 'Outstanding dues aging', 'name_hi' => 'बकाया आयु विश्लेषण', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 120],
            ['key' => 'fees.collection_daily', 'module' => 'fees', 'name' => 'Daily collection register', 'name_hi' => 'दैनिक संग्रह रजिस्टर', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 130],
            ['key' => 'fees.waiver_summary', 'module' => 'fees', 'name' => 'Fee waiver summary', 'name_hi' => 'शुल्क छूट सारांश', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 140],
            ['key' => 'fees.refund_register', 'module' => 'fees', 'name' => 'Refund register', 'name_hi' => 'धनवापसी रजिस्टर', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 150],
            ['key' => 'staff.headcount', 'module' => 'staff', 'name' => 'Staff headcount', 'name_hi' => 'स्टाफ संख्या', 'permission_key' => 'reports.hr', 'category' => 'hr', 'sort_order' => 200],
            ['key' => 'staff.attendance', 'module' => 'staff', 'name' => 'Staff attendance summary', 'name_hi' => 'स्टाफ उपस्थिति', 'permission_key' => 'reports.hr', 'category' => 'hr', 'sort_order' => 210],
            ['key' => 'staff.leave_balance', 'module' => 'staff', 'name' => 'Leave balance report', 'name_hi' => 'अवकाश शेष', 'permission_key' => 'reports.hr', 'category' => 'hr', 'sort_order' => 220],
            ['key' => 'staff.payroll_summary', 'module' => 'staff', 'name' => 'Payroll summary', 'name_hi' => 'पेरोल सारांश', 'permission_key' => 'reports.hr', 'category' => 'hr', 'sort_order' => 230],
            ['key' => 'accounts.expense_ledger', 'module' => 'accounts', 'name' => 'Expense ledger', 'name_hi' => 'खर्च खाता', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 300],
            ['key' => 'accounts.reimbursement_status', 'module' => 'accounts', 'name' => 'Reimbursement status', 'name_hi' => 'प्रतिपूर्ति स्थिति', 'permission_key' => 'reports.financial', 'category' => 'financial', 'sort_order' => 310],
            ['key' => 'communication.notice_reach', 'module' => 'communication', 'name' => 'Notice publication log', 'name_hi' => 'सूचना प्रकाशन', 'permission_key' => 'reports.academic', 'category' => 'communication', 'sort_order' => 400],
            ['key' => 'communication.dispatch_failures', 'module' => 'communication', 'name' => 'Failed dispatch log', 'name_hi' => 'विफल संदेश', 'permission_key' => 'reports.academic', 'category' => 'communication', 'sort_order' => 410],
            ['key' => 'communication.complaints_sla', 'module' => 'communication', 'name' => 'Complaint resolution SLA', 'name_hi' => 'शिकायत SLA', 'permission_key' => 'reports.academic', 'category' => 'communication', 'sort_order' => 420],
        ];
    }

    public function ensureDefaults(): int
    {
        $count = 0;

        foreach ($this->defaultDefinitions() as $definition) {
            ReportDefinition::query()->updateOrCreate(
                ['key' => $definition['key']],
                $definition + ['supports_export' => true, 'is_active' => true],
            );
            $count++;
        }

        return $count;
    }

    /**
     * @return Collection<int, ReportDefinition>
     */
    public function listForUser(User $user): Collection
    {
        return ReportDefinition::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('sort_order')
            ->get()
            ->filter(function (ReportDefinition $report) use ($user): bool {
                if (! $report->permission_key) {
                    return true;
                }

                return $user->hasPermission($report->permission_key);
            })
            ->values();
    }

    /**
     * @return array<string, string>
     */
    public function categoryLabels(): array
    {
        return [
            'academic' => 'Academic',
            'financial' => 'Financial',
            'hr' => 'HR & Payroll',
            'communication' => 'Communication',
            'management' => 'Management',
        ];
    }
}
