<?php

namespace App\Services\Reports;

use App\Models\ApprovalRequest;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\DailyCashClosing;
use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\ExportLog;
use App\Models\FeeAdjustment;
use App\Models\FeePayment;
use App\Models\Homework;
use App\Models\LeaveBalance;
use App\Models\MarksEntry;
use App\Models\MessageDispatch;
use App\Models\Notice;
use App\Models\Payslip;
use App\Models\Refund;
use App\Models\Reimbursement;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TimetableSlot;
use App\Services\FeeLedgerService;
use Illuminate\Support\Collection;
use RuntimeException;

/** The rows behind each report in the hub. Dates are applied where a report is about a period. */
class ReportDataService
{
    public function __construct(private FeeLedgerService $ledger) {}

    /**
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    public function build(string $key, int $sessionId, string $from, string $to): array
    {
        $period = [$from.' 00:00:00', $to.' 23:59:59'];
        $date = fn ($value): ?string => $value?->format('d-m-Y');

        return match ($key) {
            'academic.student_register' => [
                ['Admission no', 'Name', 'Class', 'Section', 'DOB', 'Gender', 'Admitted', 'Guardian', 'Mobile', 'Status'],
                $this->rows(Student::query()->with(['schoolClass', 'section', 'guardians'])->where('academic_session_id', $sessionId)->orderBy('admission_no')->get(), fn (Student $s) => [
                    $s->admission_no, $s->fullName(), $s->schoolClass?->name, $s->section?->name, $date($s->date_of_birth), $s->gender, $date($s->admission_date),
                    $s->guardians->first()?->name, $s->guardians->first()?->mobile, $s->status,
                ]),
            ],
            'academic.student_strength' => [
                ['Class code', 'Class name', 'Students'],
                $this->rows(SchoolClass::query()->withCount(['students' => fn ($q) => $q->where('academic_session_id', $sessionId)->where('status', 'active')])->orderBy('sort_order')->get(), fn (SchoolClass $c) => [$c->code, $c->name, $c->students_count]),
            ],
            'academic.admissions' => [
                ['Admission date', 'Admission no', 'Name', 'Class'],
                $this->rows(Student::query()->with('schoolClass')->whereDate('admission_date', '>=', $from)->whereDate('admission_date', '<=', $to)->orderBy('admission_date')->get(), fn (Student $s) => [$date($s->admission_date), $s->admission_no, $s->fullName(), $s->schoolClass?->name]),
            ],
            'academic.withdrawals' => [
                ['Withdrawal date', 'Admission no', 'Name', 'Class', 'Reason', 'Moved to'],
                $this->rows(Student::query()->with('schoolClass')->whereNotNull('withdrawal_date')->whereDate('withdrawal_date', '>=', $from)->whereDate('withdrawal_date', '<=', $to)->get(), fn (Student $s) => [$date($s->withdrawal_date), $s->admission_no, $s->fullName(), $s->schoolClass?->name, $s->withdrawal_reason, $s->transfer_to_school]),
            ],
            'academic.promotions' => [
                ['Admission no', 'Name', 'Session', 'Class', 'Section', 'Enrolled on', 'Status'],
                $this->rows(Student::query()->with(['enrollments.academicSession', 'enrollments.schoolClass', 'enrollments.section'])->has('enrollments', '>', 1)->get()->flatMap(fn (Student $s) => $s->enrollments->sortBy('academic_session_id')->map(fn ($e) => [$s, $e])), fn (array $pair) => [
                    $pair[0]->admission_no, $pair[0]->fullName(), $pair[1]->academicSession?->name, $pair[1]->schoolClass?->name, $pair[1]->section?->name, (string) $pair[1]->enrolled_on, $pair[1]->status,
                ]),
            ],
            'academic.enrollment_pipeline' => [
                ['Enquiry no', 'Student', 'Status', 'Stage', 'Class', 'Guardian mobile', 'Created'],
                $this->rows(Enquiry::query()->with('schoolClass')->whereBetween('created_at', $period)->orderByDesc('id')->get(), fn (Enquiry $e) => [$e->enquiry_no, $e->displayStudentName(), $e->status, $e->workflow_stage, $e->schoolClass?->name, $e->guardian_mobile, $date($e->created_at)]),
            ],
            'academic.attendance_summary' => [
                ['Admission no', 'Name', 'Class', 'Present', 'Late', 'Absent', 'Leave', 'Percentage'],
                $this->rows(StudentAttendance::query()->with(['student.schoolClass'])->where('academic_session_id', $sessionId)->whereDate('attendance_date', '>=', $from)->whereDate('attendance_date', '<=', $to)->get()->groupBy('student_id'), function (Collection $rows) {
                    $student = $rows->first()->student;
                    $count = fn (string $status): int => $rows->where('status', $status)->count();

                    return [$student?->admission_no, $student?->fullName(), $student?->schoolClass?->name, $count('present'), $count('late'), $count('absent'), $count('leave'), round(($count('present') + $count('late')) / max(1, $rows->count()) * 100, 1)];
                }),
            ],
            'academic.attendance_daily' => [
                ['Date', 'Admission no', 'Name', 'Class', 'Section', 'Status', 'Marked by'],
                $this->rows(StudentAttendance::query()->with(['student', 'schoolClass', 'section', 'marker'])->whereDate('attendance_date', '>=', $from)->whereDate('attendance_date', '<=', $to)->orderBy('attendance_date')->limit(20000)->get(), fn (StudentAttendance $a) => [$date($a->attendance_date), $a->student?->admission_no, $a->student?->fullName(), $a->schoolClass?->name, $a->section?->name, $a->status, $a->marker?->name]),
            ],
            'attendance.section_wise' => [
                ['Class', 'Section', 'Entries', 'Present or late', 'Percentage'],
                $this->rows(Section::query()->with('schoolClass')->where('academic_session_id', $sessionId)->orderBy('school_class_id')->get(), function (Section $section) use ($from, $to) {
                    $query = StudentAttendance::query()->where('section_id', $section->id)->whereDate('attendance_date', '>=', $from)->whereDate('attendance_date', '<=', $to);
                    $total = (clone $query)->count();
                    $present = $query->whereIn('status', ['present', 'late'])->count();

                    return [$section->schoolClass?->name, $section->name, $total, $present, $total ? round($present / $total * 100, 1) : null];
                }),
            ],
            'attendance.corrections' => [
                ['Requested', 'Student', 'Attendance date', 'From', 'To', 'Reason', 'Status', 'Requested by', 'Reviewed by'],
                $this->rows(AttendanceCorrection::query()->with(['attendance.student', 'requester', 'reviewer'])->whereBetween('created_at', $period)->get(), fn (AttendanceCorrection $c) => [$date($c->created_at), $c->attendance?->student?->fullName(), $date($c->attendance?->attendance_date), $c->old_status, $c->new_status, $c->reason, $c->status, $c->requester?->name, $c->reviewer?->name]),
            ],
            'academic.homework_status' => [
                ['Title', 'Class', 'Section', 'Subject', 'Due', 'Status'],
                $this->rows(Homework::query()->with(['schoolClass', 'section', 'subject'])->where('academic_session_id', $sessionId)->orderByDesc('due_on')->get(), fn (Homework $h) => [$h->title, $h->schoolClass?->name, $h->section?->name, $h->subject?->name, $date($h->due_on), $h->status]),
            ],
            'academic.timetable_coverage' => [
                ['Class', 'Section', 'Periods planned', 'Published'],
                $this->rows(Section::query()->with('schoolClass')->where('academic_session_id', $sessionId)->orderBy('school_class_id')->get(), fn (Section $s) => [$s->schoolClass?->name, $s->name, TimetableSlot::query()->where('section_id', $s->id)->count(), TimetableSlot::query()->where('section_id', $s->id)->where('status', TimetableSlot::STATUS_PUBLISHED)->count()]),
            ],
            'academic.exam_results' => [
                ['Examination', 'Admission no', 'Student', 'Subject', 'Maximum', 'Marks', 'Grade', 'Version'],
                $this->rows(MarksEntry::query()->with(['examination', 'student', 'examSubject.subject'])->where('status', MarksEntry::STATUS_PUBLISHED)->whereHas('examination', fn ($q) => $q->where('academic_session_id', $sessionId))->orderByDesc('version')->get()->unique(fn (MarksEntry $m) => $m->exam_subject_id.'-'.$m->student_id), fn (MarksEntry $m) => [$m->examination?->name, $m->student?->admission_no, $m->student?->fullName(), $m->examSubject?->subject?->name, $m->examSubject?->is_descriptive ? null : (float) $m->examSubject?->max_marks, $m->marks_obtained === null ? null : (float) $m->marks_obtained, $m->grade, $m->version]),
            ],
            'academic.report_cards' => [
                ['Examination', 'Admission no', 'Student', 'Status', 'Published'],
                $this->rows(ReportCard::query()->with(['examination', 'student'])->where('academic_session_id', $sessionId)->get(), fn (ReportCard $c) => [$c->examination?->name, $c->student?->admission_no, $c->student?->fullName(), $c->status, $date($c->published_at)]),
            ],
            'fees.collection_daily', 'fees.collection_cash', 'fees.collection_upi' => [
                ['Date', 'Receipt', 'Admission no', 'Student', 'Class', 'Mode', 'Reference', 'Amount', 'Status', 'Collected by'],
                $this->rows($this->payments($from, $to)->when($key !== 'fees.collection_daily', fn (Collection $rows) => $rows->where('mode', $key === 'fees.collection_cash' ? 'cash' : 'upi')), fn (FeePayment $p) => [$date($p->paid_on), $p->receipt?->receipt_no, $p->student?->admission_no, $p->student?->fullName(), $p->student?->schoolClass?->name, $p->mode, $p->reference_no ?? $p->cheque_no, (float) $p->amount, $p->status, $p->recorder?->name]),
            ],
            'fees.collection_trend' => [
                ['Month', 'Receipts', 'Amount'],
                $this->rows($this->payments($from, $to)->where('status', FeePayment::STATUS_POSTED)->groupBy(fn (FeePayment $p) => $p->paid_on->format('Y-m'))->sortKeys(), fn (Collection $rows, $month) => [$month, $rows->count(), round((float) $rows->sum('amount'), 2)]),
            ],
            'fees.collection_class' => [
                ['Class', 'Receipts', 'Amount'],
                $this->rows($this->payments($from, $to)->where('status', FeePayment::STATUS_POSTED)->groupBy(fn (FeePayment $p) => $p->student?->schoolClass?->name ?? '—'), fn (Collection $rows, $class) => [$class, $rows->count(), round((float) $rows->sum('amount'), 2)]),
            ],
            'fees.student_ledger' => [
                ['Admission no', 'Student', 'Class', 'Billed', 'Late fee', 'Waived', 'Paid', 'Outstanding'],
                $this->rows(Student::query()->with('schoolClass')->whereHas('feeAccounts', fn ($q) => $q->where('academic_session_id', $sessionId))->orderBy('admission_no')->get(), function (Student $s) use ($sessionId) {
                    $l = $this->ledger->studentLedger($s, $sessionId);

                    return [$s->admission_no, $s->fullName(), $s->schoolClass?->name, $l['original'], $l['late_fee'], $l['waived'], $l['paid'], $l['outstanding']];
                }),
            ],
            'fees.defaulters' => [
                ['Admission no', 'Student', 'Class', 'Outstanding', 'Overdue days'],
                $this->rows($this->ledger->defaulters($sessionId), fn (array $r) => [$r['student']->admission_no, $r['student']->fullName(), $r['student']->schoolClass?->name, round($r['outstanding'], 2), $r['overdue_days']]),
            ],
            'fees.dues_aging' => [
                ['Age of dues', 'Students', 'Outstanding'],
                $this->rows($this->ledger->defaulters($sessionId)->groupBy(fn (array $r) => match (true) {
                    $r['overdue_days'] <= 30 => '0-30 days', $r['overdue_days'] <= 60 => '31-60 days', $r['overdue_days'] <= 90 => '61-90 days', default => 'Over 90 days',
                }), fn (Collection $rows, $bucket) => [$bucket, $rows->count(), round((float) $rows->sum('outstanding'), 2)]),
            ],
            'fees.waiver_summary', 'fees.scholarships' => [
                ['Admission no', 'Student', 'Type', 'Amount', 'Reason', 'From', 'To', 'Status'],
                $this->rows(FeeAdjustment::query()->with('student')->where('academic_session_id', $sessionId)->when($key === 'fees.scholarships', fn ($q) => $q->where('type', 'scholarship'), fn ($q) => $q->where('type', '!=', 'scholarship'))->get(), fn (FeeAdjustment $a) => [$a->student?->admission_no, $a->student?->fullName(), $a->type, (float) $a->amount, $a->reason, $date($a->effective_from), $date($a->effective_to), $a->status]),
            ],
            'fees.refund_register' => [
                ['Refund receipt', 'Admission no', 'Student', 'Type', 'Amount', 'Reason', 'Status', 'Reference', 'Executed'],
                $this->rows(Refund::query()->with('student')->whereBetween('created_at', $period)->get(), fn (Refund $r) => [$r->refund_receipt_no, $r->student?->admission_no, $r->student?->fullName(), $r->type, (float) $r->amount, $r->reason, $r->status, $r->execution_reference, $date($r->executed_at)]),
            ],
            'fees.cash_closing' => [
                ['Date', 'Cash', 'UPI', 'Bank', 'Cheque', 'Total closed', 'Receipts', 'Receipts today', 'Difference'],
                $this->rows(DailyCashClosing::query()->whereDate('closing_date', '>=', $from)->whereDate('closing_date', '<=', $to)->orderBy('closing_date')->get(), function (DailyCashClosing $c) {
                    // Compared with what the books say now, so a later reversal shows up.
                    $now = (float) FeePayment::query()->whereDate('paid_on', $c->closing_date)->where('status', FeePayment::STATUS_POSTED)->sum('amount');

                    return [(string) $c->closing_date?->format('d-m-Y'), (float) $c->cash_total, (float) $c->upi_total, (float) $c->bank_total, (float) $c->cheque_total, (float) $c->grand_total, $c->receipt_count, $now, round($now - (float) $c->grand_total, 2)];
                }),
            ],
            'staff.headcount' => [
                ['Employee code', 'Name', 'Designation', 'Department', 'Status'],
                $this->rows(Staff::query()->orderBy('employee_code')->get(), fn (Staff $s) => [$s->employee_code, $s->fullName(), $s->designation, $s->department, $s->status]),
            ],
            'staff.attendance' => [
                ['Employee code', 'Name', 'Present', 'Late', 'Absent', 'Leave'],
                $this->rows(StaffAttendance::query()->with('staff')->whereDate('attendance_date', '>=', $from)->whereDate('attendance_date', '<=', $to)->get()->groupBy('staff_id'), fn (Collection $rows) => [$rows->first()->staff?->employee_code, $rows->first()->staff?->fullName(), $rows->where('status', 'present')->count(), $rows->where('status', 'late')->count(), $rows->where('status', 'absent')->count(), $rows->where('status', 'leave')->count()]),
            ],
            'staff.leave_balance' => [
                ['Employee code', 'Name', 'Year', 'Leave type', 'Allowed', 'Used', 'Left'],
                $this->rows(LeaveBalance::query()->with('staff')->orderBy('staff_id')->get(), fn (LeaveBalance $b) => [$b->staff?->employee_code, $b->staff?->fullName(), $b->year, $b->leave_type, (float) $b->allocated, (float) $b->used, (float) $b->allocated - (float) $b->used]),
            ],
            'staff.payroll_summary' => [
                ['Year', 'Month', 'Employee code', 'Name', 'Gross', 'Deductions', 'Net'],
                $this->rows(Payslip::query()->with(['staff', 'payrollRun'])->get(), fn (Payslip $p) => [$p->payrollRun?->year, $p->payrollRun?->month, $p->staff?->employee_code, $p->staff?->fullName(), (float) $p->gross, (float) $p->deductions, (float) $p->net]),
            ],
            'accounts.expense_ledger' => [
                ['Date', 'Title', 'Category', 'Vendor', 'Amount', 'Status', 'Payment reference'],
                $this->rows(Expense::query()->with('vendor')->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->orderBy('expense_date')->get(), fn (Expense $e) => [$date($e->expense_date), $e->title, $e->category, $e->vendor?->name, (float) $e->amount, $e->status, $e->payment_reference]),
            ],
            'accounts.reimbursement_status' => [
                ['Date', 'Claimant', 'Title', 'Amount', 'Bill no', 'Status', 'Voucher'],
                $this->rows(Reimbursement::query()->with('claimant')->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->get(), fn (Reimbursement $r) => [$date($r->expense_date), $r->claimant?->name, $r->title, (float) $r->amount, $r->bill_no, $r->status, $r->voucher_no]),
            ],
            'communication.notice_reach' => [
                ['Title', 'Audience', 'Status', 'Published', 'Expires'],
                $this->rows(Notice::query()->orderByDesc('id')->get(), fn (Notice $n) => [$n->title, $n->audience, $n->status, $date($n->published_at), $date($n->expires_at)]),
            ],
            'communication.dispatch_failures' => [
                ['When', 'Event', 'Channel', 'Recipient', 'Error', 'Attempts'],
                $this->rows(MessageDispatch::query()->where('status', MessageDispatch::STATUS_FAILED)->whereBetween('created_at', $period)->get(), fn (MessageDispatch $d) => [$date($d->failed_at), $d->event_key, $d->channel, $d->recipient_address, $d->error_message, $d->attempts]),
            ],
            'communication.complaints_sla' => [
                ['Ticket', 'Subject', 'Status', 'Raised', 'Resolved', 'Days taken'],
                $this->rows(Complaint::query()->whereBetween('created_at', $period)->get(), fn (Complaint $c) => [$c->ticket_no, $c->subject, $c->status, $date($c->created_at), $date($c->resolved_at), $c->resolved_at ? (int) $c->created_at->diffInDays($c->resolved_at, true) : null]),
            ],
            'management.approvals_pending', 'management.approvals_decided' => [
                ['Reference', 'Type', 'Title', 'Amount', 'Status', 'Requested by', 'Requested', 'Decisions'],
                $this->rows(ApprovalRequest::query()->with(['creator', 'actions.actor'])->whereBetween('created_at', $period)->get()->filter(fn (ApprovalRequest $a) => $a->isOpen() === ($key === 'management.approvals_pending')), fn (ApprovalRequest $a) => [
                    $a->reference(), $a->type, $a->title, $a->amount === null ? null : (float) $a->amount, $a->status, $a->creator?->name, $date($a->created_at),
                    $a->actions->whereIn('action', ['verify', 'recommend', 'approve', 'reject', 'return', 'execute'])->map(fn ($x) => $x->action.' by '.$x->actor?->name.' '.$x->created_at?->format('d-m-Y H:i'))->implode('; '),
                ]),
            ],
            'management.audit_log' => [
                ['When', 'User', 'Role', 'Module', 'Action', 'Record', 'Before', 'After', 'Reason', 'IP'],
                $this->rows(AuditLog::query()->with('user')->whereBetween('created_at', $period)->latest('created_at')->limit(20000)->get(), fn (AuditLog $l) => [$l->created_at->timezone('Asia/Kolkata')->format('d-m-Y H:i'), $l->user?->name, $l->user_role, $l->module, $l->action, class_basename((string) $l->auditable_type).' '.$l->auditable_id, $l->old_values ? json_encode($l->old_values, JSON_UNESCAPED_UNICODE) : null, $l->new_values ? json_encode($l->new_values, JSON_UNESCAPED_UNICODE) : null, $l->reason, $l->ip_address]),
            ],
            'management.export_history' => [
                ['When', 'User', 'Report', 'Format', 'Rows'],
                $this->rows(ExportLog::query()->with('user')->whereBetween('created_at', $period)->latest()->get(), fn (ExportLog $e) => [$e->created_at->timezone('Asia/Kolkata')->format('d-m-Y H:i'), $e->user?->name, $e->report_key, $e->format, $e->row_count]),
            ],
            default => throw new RuntimeException('This report is not available yet.'),
        };
    }

    /**
     * @return Collection<int, FeePayment>
     */
    private function payments(string $from, string $to): Collection
    {
        return FeePayment::query()
            ->with(['receipt', 'student.schoolClass', 'recorder'])
            ->whereDate('paid_on', '>=', $from)
            ->whereDate('paid_on', '<=', $to)
            ->orderBy('paid_on')
            ->get();
    }

    /**
     * @return list<list<string|int|float|null>>
     */
    private function rows(Collection $items, callable $map): array
    {
        return $items->map($map)->values()->all();
    }
}
