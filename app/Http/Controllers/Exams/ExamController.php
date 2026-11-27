<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Examination;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\Exams\ExamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ExamController extends Controller
{
    public function index(Request $request, ExamService $exams): View
    {
        $sessionId = $this->sessionId($request);
        $examinations = $exams->listForSession($sessionId);

        return view('exams.index', compact('examinations', 'sessionId'));
    }

    public function create(Request $request): View
    {
        return view('exams.create', [
            'sessionId' => $this->sessionId($request),
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, ExamService $exams): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'exam_type' => ['nullable', 'string', 'max:30'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'uses_descriptive_grades' => ['sometimes', 'boolean'],
        ]);

        $data['academic_session_id'] = $this->sessionId($request);
        $data['uses_descriptive_grades'] = $request->boolean('uses_descriptive_grades');

        $exam = $exams->createExam($data, $request->user());

        return redirect()->route('exams.show', $exam)->with('success', 'Examination created.');
    }

    public function show(Request $request, Examination $exam, ExamService $exams): View
    {
        abort_unless($exam->academic_session_id === $this->sessionId($request), 404);

        $exam->load(['examSubjects.subject', 'examSubjects.schoolClass', 'creator', 'reportCards.student']);

        $classes = SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get();
        $subjects = Subject::query()->where('is_active', true)->orderBy('name')->get();
        $sections = Section::query()
            ->where('academic_session_id', $exam->academic_session_id)
            ->orderBy('name')
            ->get();

        return view('exams.show', compact('exam', 'classes', 'subjects', 'sections'));
    }

    public function addSubject(Request $request, Examination $exam, ExamService $exams): RedirectResponse
    {
        abort_unless($exam->academic_session_id === $this->sessionId($request), 404);

        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'max_marks' => ['nullable', 'numeric', 'min:1'],
            'pass_marks' => ['nullable', 'numeric', 'min:0'],
            'is_descriptive' => ['sometimes', 'boolean'],
        ]);

        $data['is_descriptive'] = $request->boolean('is_descriptive');

        try {
            $exams->addSubject($exam, $data);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Subject added to examination.');
    }

    public function submitForPublish(Request $request, Examination $exam, ExamService $exams): RedirectResponse
    {
        abort_unless($exam->academic_session_id === $this->sessionId($request), 404);

        try {
            $exams->submitForPublish($exam, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Submitted for publish.');
    }

    public function publish(Request $request, Examination $exam, ExamService $exams): RedirectResponse
    {
        abort_unless($exam->academic_session_id === $this->sessionId($request), 404);

        try {
            $exams->publishExam($exam, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Examination published and report cards generated.');
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
