<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\StudentAttendance;
use App\Services\AccessScope;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request, AccessScope $scope): View
    {
        $corrections = AttendanceCorrection::query()
            ->with(['attendance.student', 'requester', 'reviewer'])
            ->when(! $scope->seesWholeSchool($request->user()), fn ($q) => $q->whereHas('attendance', fn ($a) => $a->whereIn('section_id', $scope->sectionIds($request->user()))))
            ->latest()
            ->paginate(20);

        return view('attendance.corrections', compact('corrections'));
    }

    public function store(Request $request, StudentAttendance $attendance, AttendanceService $attendanceService): RedirectResponse
    {
        $data = $request->validate([
            'new_status' => ['required', 'in:present,absent,late,leave'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $attendanceService->requestCorrection($attendance, $data['new_status'], $data['reason'], $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Correction request submitted for principal approval.');
    }

    public function approve(Request $request, AttendanceCorrection $correction, AttendanceService $attendanceService): RedirectResponse
    {
        abort_unless($request->user()->hasAnyPermission('attendance.correct.approve') || $request->user()->isManagement() || $request->user()->hasRole('principal'), 403);

        try {
            $attendanceService->reviewCorrection($correction, true, $request->user(), $request->input('review_notes'));
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Correction approved and attendance updated.');
    }

    public function reject(Request $request, AttendanceCorrection $correction, AttendanceService $attendanceService): RedirectResponse
    {
        abort_unless($request->user()->hasAnyPermission('attendance.correct.approve') || $request->user()->isManagement() || $request->user()->hasRole('principal'), 403);

        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:500']]);
        try {
            $attendanceService->reviewCorrection($correction, false, $request->user(), $data['review_notes'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Correction rejected.');
    }
}
