<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\ReportDefinition;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Services\FeeLedgerService;
use App\Services\Reports\ExportAuditService;
use App\Support\Money;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function export(
        Request $request,
        string $key,
        FeeLedgerService $ledger,
        ExportAuditService $audit,
    ): StreamedResponse {
        $report = ReportDefinition::query()->where('key', $key)->where('is_active', true)->firstOrFail();

        abort_unless($request->user()?->hasPermission($report->permission_key ?? 'reports.academic'), 403);
        abort_unless($report->supports_export, 404);

        $sessionId = (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));

        [$headers, $rows] = $this->buildRows($report->key, $sessionId, $ledger);

        $filename = str_replace('.', '-', $report->key).'-'.now('Asia/Kolkata')->format('Ymd-His').'.csv';

        $audit->log(
            $report->module,
            $report->key,
            'csv',
            count($rows),
            $request->user(),
            ['session_id' => $sessionId],
        );

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    private function buildRows(string $key, int $sessionId, FeeLedgerService $ledger): array
    {
        return match ($key) {
            'academic.student_strength' => [
                ['Class code', 'Class name', 'Students'],
                SchoolClass::query()->withCount(['students' => fn ($q) => $q->where('academic_session_id', $sessionId)->where('status', 'active')])
                    ->orderBy('sort_order')
                    ->get()
                    ->map(fn (SchoolClass $class) => [$class->code, $class->name, $class->students_count])
                    ->all(),
            ],
            'academic.enrollment_pipeline' => [
                ['Enquiry no', 'Student', 'Status', 'Class'],
                Enquiry::query()->with('schoolClass')->orderByDesc('id')->limit(500)->get()
                    ->map(fn (Enquiry $e) => [$e->enquiry_no, $e->student_name, $e->status, $e->schoolClass?->name])
                    ->all(),
            ],
            'fees.defaulters' => [
                ['Admission', 'Student', 'Class', 'Outstanding', 'Overdue days'],
                $ledger->defaulters($sessionId)->map(function (array $row) {
                    $student = $row['student'];

                    return [
                        $student->admission_no,
                        $student->fullName(),
                        $student->schoolClass?->name,
                        Money::format($row['outstanding'], false),
                        $row['overdue_days'],
                    ];
                })->all(),
            ],
            'staff.headcount' => [
                ['Employee code', 'Name', 'Designation', 'Department', 'Status'],
                Staff::query()->orderBy('employee_code')->get()
                    ->map(fn (Staff $s) => [$s->employee_code, $s->fullName(), $s->designation, $s->department, $s->status])
                    ->all(),
            ],
            default => [
                ['Admission', 'Student', 'Class', 'Status'],
                Student::query()
                    ->where('academic_session_id', $sessionId)
                    ->with('schoolClass')
                    ->orderBy('admission_no')
                    ->limit(1000)
                    ->get()
                    ->map(fn (Student $s) => [$s->admission_no, $s->fullName(), $s->schoolClass?->name, $s->status])
                    ->all(),
            ],
        };
    }
}
