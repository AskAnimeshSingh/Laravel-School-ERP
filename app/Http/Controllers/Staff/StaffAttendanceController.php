<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Services\Staff\StaffAttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffAttendanceController extends Controller
{
    public function index(StaffAttendanceService $attendanceService): View
    {
        $today = now('Asia/Kolkata')->toDateString();
        $staff = Staff::query()->appointed()->orderBy('employee_code')->get();
        $marked = StaffAttendance::query()
            ->whereDate('attendance_date', $today)
            ->get()
            ->keyBy('staff_id');

        return view('staff.attendance.index', [
            'staff' => $staff,
            'marked' => $marked,
            'today' => $today,
            'summary' => $attendanceService->todaySummary(),
        ]);
    }

    public function store(Request $request, StaffAttendanceService $attendanceService): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'string', 'max:20'],
            'remarks' => ['nullable', 'string', 'max:200'],
        ]);

        $staff = Staff::query()->findOrFail($data['staff_id']);

        try {
            $attendanceService->markDaily($staff, $data['attendance_date'], $data['status'], $request->user(), $data['remarks'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Attendance saved.');
    }
}
