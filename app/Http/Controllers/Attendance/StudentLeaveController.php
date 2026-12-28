<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\StudentLeave;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentLeaveController extends Controller
{
    public function index(Request $request, AccessScope $scope): View
    {
        $leaves = StudentLeave::query()
            ->with(['student.schoolClass', 'student.section', 'requester'])
            ->whereHas('student', fn ($q) => $scope->students($q, $request->user()))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(25);

        return view('attendance.leaves', compact('leaves'));
    }

    public function decide(Request $request, StudentLeave $leave, AccessScope $scope, AuditLogger $auditLogger, Notifier $notifier): RedirectResponse
    {
        abort_unless($scope->canSeeStudent($request->user(), (int) $leave->student_id), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($leave->status !== StudentLeave::PENDING) {
            return back()->with('error', 'This leave has already been decided.');
        }

        $leave->update([
            'status' => $data['decision'],
            'decision_note' => $data['decision_note'] ?? null,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);
        $auditLogger->log('attendance', 'student_leave.'.$data['decision'], $leave);
        $notifier->guardiansOf([$leave->student_id], 'Leave '.$data['decision'], $leave->starts_on->format('d-m-Y').' to '.$leave->ends_on->format('d-m-Y'), 'leave.decided');

        return back()->with('success', 'Leave '.$data['decision'].'.');
    }
}
