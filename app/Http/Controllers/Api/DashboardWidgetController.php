<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\ApprovalRequest;
use App\Models\DashboardWidget;
use App\Models\Enquiry;
use App\Models\Refund;
use App\Models\Reimbursement;
use App\Models\Staff;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\FeeCollectionService;
use App\Services\FeeLedgerService;
use App\Services\Staff\StaffAttendanceService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardWidgetController extends Controller
{
    public function show(Request $request, string $key): JsonResponse
    {
        $user = $request->user();

        $widget = DashboardWidget::query()->where('key', $key)->where('is_active', true)->first();
        abort_unless($widget && $widget->isVisibleTo($user), 403);

        $sessionId = (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
        $cacheKey = "widget:{$key}:{$sessionId}";

        $payload = Cache::remember($cacheKey, now()->addSeconds(60), function () use ($key, $sessionId): array {
            $attendanceSummary = app(AttendanceService::class)->todaySummary();
            $collections = app(FeeCollectionService::class);
            $ledger = app(FeeLedgerService::class);
            $todaySummary = $collections->collectionSummaryForDate(now('Asia/Kolkata'));
            $totalDues = $ledger->totalDues($sessionId);

            return match ($key) {
                'kpi.students' => [
                    'label' => 'Total Students',
                    'value' => Student::query()->active()->count(),
                    'meta' => Enquiry::query()->where('status', Enquiry::STATUS_NEW)->count().' new enquiries',
                    'tone' => 'info',
                ],
                'kpi.staff' => [
                    'label' => 'Total Staff',
                    'value' => Staff::query()->appointed()->count(),
                    'meta' => Staff::query()->appointed()->where('department', 'Academic')->count().' academic · '
                        .Staff::query()->appointed()->where('department', '!=', 'Academic')->count().' other',
                    'tone' => 'success',
                ],
                'kpi.tasks' => [
                    'label' => 'Today Tasks',
                    'value' => ApprovalRequest::query()->whereIn('status', [
                        ApprovalRequest::STATUS_PENDING_APPROVAL,
                        ApprovalRequest::STATUS_PENDING_RECOMMEND,
                        ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL,
                        ApprovalRequest::STATUS_PENDING_EXECUTION,
                    ])->count(),
                    'meta' => 'Open approval queue',
                    'tone' => 'purple',
                ],
                'accounts.pending_payouts' => [
                    'label' => 'Pending Payouts',
                    'value' => Refund::query()->where('status', Refund::STATUS_PENDING_EXECUTION)->count()
                        + Reimbursement::query()->where('status', Reimbursement::STATUS_APPROVED)->count(),
                    'meta' => 'Refunds to execute · reimbursements to pay',
                    'tone' => 'warning',
                ],
                'kpi.collection_today' => [
                    'label' => 'Total Collection',
                    'value' => Money::format($todaySummary['total']),
                    'meta' => $todaySummary['receipt_count'].' receipts today',
                    'tone' => 'warning',
                ],
                'kpi.dues' => [
                    'label' => 'Total Fees Pending',
                    'value' => Money::format($totalDues),
                    'meta' => 'Outstanding',
                    'tone' => 'danger',
                ],
                'fees.collection_modes' => [
                    'label' => 'Fees Collection Overview',
                    'total' => Money::format($todaySummary['total']),
                    'modes' => [
                        'Cash' => Money::format($todaySummary['cash']),
                        'UPI' => Money::format($todaySummary['upi']),
                        'Bank' => Money::format($todaySummary['bank']),
                        'Cheque' => Money::format($todaySummary['cheque']),
                    ],
                ],
                'attendance.students_today' => [
                    'label' => 'Student Attendance',
                    'present' => $attendanceSummary['present'],
                    'absent' => $attendanceSummary['absent'],
                    'late' => $attendanceSummary['late'],
                    'unmarked' => $attendanceSummary['unmarked'],
                ],
                'attendance.staff_today' => (function (): array {
                    $staffSummary = app(StaffAttendanceService::class)->todaySummary();

                    return [
                        'label' => 'Staff Attendance',
                        'present' => $staffSummary['present'],
                        'absent' => $staffSummary['absent'],
                        'late' => $staffSummary['late'],
                        'leave' => $staffSummary['leave'],
                        'unmarked' => $staffSummary['unmarked'],
                    ];
                })(),
                'activity.feed' => [
                    'label' => 'Recent Activity',
                    'items' => [],
                ],
                default => [
                    'label' => $key,
                    'value' => null,
                    'meta' => 'Widget not implemented yet',
                ],
            };
        });

        return response()->json([
            'key' => $key,
            'data' => $payload,
            'generated_at' => now('Asia/Kolkata')->toIso8601String(),
        ]);
    }
}
