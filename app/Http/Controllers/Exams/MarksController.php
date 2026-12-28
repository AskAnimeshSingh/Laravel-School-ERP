<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\ExamSubject;
use App\Models\MarksEntry;
use App\Models\TeacherAllocation;
use App\Services\Exams\MarksService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use RuntimeException;

class MarksController extends Controller
{
    public function edit(Request $request, ExamSubject $examSubject, MarksService $marks): View
    {
        $examSubject->load(['examination', 'subject', 'schoolClass']);

        abort_unless($examSubject->examination->academic_session_id === $this->sessionId($request), 404);

        $sectionId = (int) $request->query('section_id', 0);
        abort_unless($sectionId > 0, 404);

        $this->authorizeSection($request, $examSubject, $sectionId);

        $grid = $marks->gridForSection($examSubject, $sectionId);

        return view('exams.marks.edit', [
            'examSubject' => $examSubject,
            'sectionId' => $sectionId,
            'grid' => $grid,
            'descriptive' => $examSubject->usesDescriptiveMarks(),
        ]);
    }

    public function store(Request $request, ExamSubject $examSubject, MarksService $marks): RedirectResponse
    {
        $examSubject->load('examination');
        abort_unless($examSubject->examination->academic_session_id === $this->sessionId($request), 404);

        $sectionId = (int) $request->input('section_id');
        $this->authorizeSection($request, $examSubject, $sectionId);

        $rows = $request->input('marks', []);
        $payload = [];

        foreach ($rows as $studentId => $values) {
            $payload[] = [
                'student_id' => (int) $studentId,
                'marks_obtained' => $values['marks_obtained'] ?? null,
                'grade' => $values['grade'] ?? null,
                'descriptive_remark' => $values['descriptive_remark'] ?? null,
            ];
        }

        try {
            $marks->upsertDraft($examSubject, $sectionId, $payload, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Marks saved as draft.');
    }

    public function submit(Request $request, ExamSubject $examSubject, MarksService $marks): RedirectResponse
    {
        $examSubject->load('examination');
        $sectionId = (int) $request->input('section_id');
        $this->authorizeSection($request, $examSubject, $sectionId);

        $count = $marks->submitMarks($examSubject, $sectionId, $request->user());

        return $count
            ? back()->with('success', $count.' marks submitted for approval.')
            : back()->with('error', 'There are no saved draft marks to submit.');
    }

    public function approve(Request $request, ExamSubject $examSubject, MarksService $marks): RedirectResponse
    {
        $examSubject->load('examination');
        try {
            $count = $marks->approveMarks($examSubject->examination, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Approved {$count} mark sheet(s).");
    }

    public function correct(Request $request, MarksEntry $entry, MarksService $marks): RedirectResponse
    {
        $data = $request->validate([
            'marks_obtained' => ['nullable', 'numeric'],
            'grade' => ['nullable', 'string', 'max:10'],
            'descriptive_remark' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $marks->requestCorrection($entry, Arr::except($data, 'reason'), $data['reason'], $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Correction sent to management for approval.');
    }

    private function authorizeSection(Request $request, ExamSubject $examSubject, int $sectionId): void
    {
        $user = $request->user();

        if ($user->hasPermission('exams.manage') || $user->hasRole('principal')) {
            return;
        }

        $sessionId = $examSubject->examination->academic_session_id;
        $allowed = TeacherAllocation::query()
            ->where('user_id', $user->id)
            ->where('academic_session_id', $sessionId)
            ->where('school_class_id', $examSubject->school_class_id)
            ->where('section_id', $sectionId)
            ->where('is_active', true)
            ->exists();

        abort_unless($allowed && $user->hasPermission('exams.marks'), 403);
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
