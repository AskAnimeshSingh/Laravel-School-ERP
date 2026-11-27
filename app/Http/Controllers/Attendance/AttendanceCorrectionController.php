<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\StudentAttendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceCorrectionController extends Controller
{
    public function index(): View
    {
        $corrections = AttendanceCorrection::query()
            ->with(['attendance.student', 'requester', 'reviewer'])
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

        $attendanceService->requestCorrection(
            $attendance,
            $data['new_status'],
            $data['reason'],
            $request->user(),
        );

        return back()->with('success', 'Correction request submitted for principal approval.');
    }

    public function approve(Request $request, AttendanceCorrection $correction, AttendanceService $attendanceService): RedirectResponse
    {
        abort_unless($request->user()->hasAnyPermission('attendance.correct.approve') || $request->user()->isManagement() || $request->user()->hasRole('principal'), 403);

        $attendanceService->reviewCorrection($correction, true, $request->user(), $request->input('review_notes'));

        return back()->with('success', 'Correction approved and attendance updated.');
    }

    public function reject(Request $request, AttendanceCorrection $correction, AttendanceService $attendanceService): RedirectResponse
    {
        abort_unless($request->user()->hasAnyPermission('attendance.correct.approve') || $request->user()->isManagement() || $request->user()->hasRole('principal'), 403);

        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:500']]);
        $attendanceService->reviewCorrection($correction, false, $request->user(), $data['review_notes'] ?? null);

        return back()->with('success', 'Correction rejected.');
    }
}
