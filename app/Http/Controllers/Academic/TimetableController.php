<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Academic\TimetableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TimetableController extends Controller
{
    public function index(Request $request): View
    {
        $sessionId = $this->sessionId($request);
        $sectionId = $request->integer('section_id') ?: null;

        $sections = Section::query()
            ->with('schoolClass')
            ->where('academic_session_id', $sessionId)
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();

        $slots = collect();

        if ($sectionId) {
            $slots = TimetableSlot::query()
                ->with(['subject', 'teacher'])
                ->where('section_id', $sectionId)
                ->orderBy('day_of_week')
                ->orderBy('period_number')
                ->get();
        }

        return view('academic.timetable.index', [
            'sessionId' => $sessionId,
            'sections' => $sections,
            'sectionId' => $sectionId,
            'slots' => $slots,
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
            'teachers' => User::query()->whereHas('role', fn ($q) => $q->where('code', 'teacher'))->orderBy('name')->get(),
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, TimetableService $timetable): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'exists:users,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'period_number' => ['required', 'integer', 'min:1', 'max:12'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
            'replace' => ['sometimes', 'boolean'],
        ]);

        $data['academic_session_id'] = $this->sessionId($request);

        try {
            $timetable->upsertSlot($data);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return redirect()
            ->route('timetable.index', ['section_id' => $data['section_id']])
            ->with('success', 'Timetable slot saved.');
    }

    public function publish(Request $request, Section $section, TimetableService $timetable): RedirectResponse
    {
        abort_unless($section->academic_session_id === $this->sessionId($request), 404);

        $count = $timetable->publishSectionTimetable($section);

        return back()->with('success', "Published {$count} timetable slot(s).");
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
