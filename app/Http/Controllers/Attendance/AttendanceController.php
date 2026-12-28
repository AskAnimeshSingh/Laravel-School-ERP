<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;

class AttendanceController extends Controller
{
    public function index(Request $request, AttendanceService $attendanceService): View
    {
        $sessionId = (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));

        $sections = $attendanceService->markableSections($request->user(), $sessionId);
        $summary = $attendanceService->todaySummary();

        return view('attendance.index', [
            'sections' => $sections,
            'summary' => $summary,
            'date' => now('Asia/Kolkata')->toDateString(),
        ]);
    }

    public function markForm(Request $request, AttendanceService $attendanceService): View
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'date' => ['required', 'date'],
        ]);

        $section = Section::query()->with('schoolClass')->findOrFail($data['section_id']);
        abort_unless($attendanceService->canMarkSection($request->user(), $section), 403);

        $date = Carbon::parse($data['date'], 'Asia/Kolkata');

        $students = Student::query()
            ->active()
            ->where('section_id', $section->id)
            ->orderBy('first_name')
            ->get();

        $existing = StudentAttendance::query()
            ->whereDate('attendance_date', $date->toDateString())
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        return view('attendance.mark', [
            'section' => $section,
            'date' => $date,
            'students' => $students,
            'existing' => $existing,
            'windowHours' => $attendanceService->editWindowHours(),
        ]);
    }

    public function store(Request $request, AttendanceService $attendanceService): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'date' => ['required', 'date'],
            'lock_now' => ['nullable', 'boolean'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'rows.*.status' => ['required', 'in:present,absent,late,leave'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $date = Carbon::parse($data['date'], 'Asia/Kolkata');

        try {
            $saved = $attendanceService->submitDaily(
                $section,
                $date,
                $data['rows'],
                $request->user(),
                (bool) ($data['lock_now'] ?? false),
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('attendance.index')
            ->with('success', $saved->count().' attendance rows saved for '.$section->label().' on '.$date->format('d-m-Y'));
    }
}
