<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\ReportDefinition;
use App\Services\AuditLogger;
use App\Services\Reports\ExportAuditService;
use App\Services\Reports\ReportDataService;
use App\Services\SettingsService;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    /** CSV for Excel, or a printable page that the browser saves as PDF. */
    public function export(Request $request, string $key, ReportDataService $data, ExportAuditService $audit, AuditLogger $auditLogger, SettingsService $settings): StreamedResponse|View
    {
        $report = ReportDefinition::query()->where('key', $key)->where('is_active', true)->firstOrFail();

        abort_unless($request->user()?->hasPermission($report->permission_key ?? 'reports.academic'), 403);
        abort_unless($report->supports_export, 404);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'format' => ['nullable', 'in:csv,print'],
        ]);

        $session = AcademicSession::query()->find($request->session()->get('academic_session_id'))
            ?? AcademicSession::query()->current()->first();
        $from = Carbon::parse($filters['from'] ?? $session?->starts_on ?? now()->startOfYear())->toDateString();
        $to = Carbon::parse($filters['to'] ?? now('Asia/Kolkata'))->toDateString();
        $format = $filters['format'] ?? 'csv';

        [$headers, $rows] = $data->build($report->key, (int) $session?->id, $from, $to);

        $audit->log($report->module, $report->key, $format, count($rows), $request->user(), ['session_id' => $session?->id, 'from' => $from, 'to' => $to]);
        $auditLogger->log('reports', 'export', $report, null, ['format' => $format, 'rows' => count($rows)]);

        if ($format === 'print') {
            return view('reports.print', compact('report', 'headers', 'rows', 'from', 'to') + ['schoolName' => $settings->schoolName(), 'session' => $session]);
        }

        return Csv::download(str_replace('.', '-', $report->key).'-'.now('Asia/Kolkata')->format('Ymd-His').'.csv', $headers, $rows);
    }
}
