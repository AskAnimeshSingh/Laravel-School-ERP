<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\Academic\HomeworkService;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class HomeworkController extends Controller
{
    public function index(Request $request, HomeworkService $homework): View
    {
        $sessionId = $this->sessionId($request);
        $classId = $request->integer('class_id') ?: null;
        $sectionId = $request->integer('section_id') ?: null;
        $publishedOnly = ! $request->user()->hasPermission('homework.manage');

        $items = $homework->listForClassSection($sessionId, $classId, $sectionId, $publishedOnly);

        return view('academic.homework.index', [
            'homeworks' => $items,
            'sessionId' => $sessionId,
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'classId' => $classId,
            'sectionId' => $sectionId,
        ]);
    }

    public function create(Request $request): View
    {
        $sessionId = $this->sessionId($request);

        return view('academic.homework.create', [
            'sessionId' => $sessionId,
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'sections' => $this->sectionsFor($request, $sessionId),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, HomeworkService $homework): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'due_on' => ['required', 'date'],
            'attachments.*' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $data['academic_session_id'] = $this->sessionId($request);
        $this->authorizeTarget($request, (int) $data['school_class_id'], $data['section_id'] ?? null);

        $files = $request->file('attachments', []) ?? [];

        $homework->create($data, $request->user(), is_array($files) ? $files : []);

        return redirect()->route('homework.index')->with('success', 'Homework draft saved.');
    }

    public function edit(Request $request, Homework $homework): View
    {
        abort_unless($homework->academic_session_id === $this->sessionId($request), 404);
        abort_unless($homework->status === Homework::STATUS_DRAFT, 403);
        $this->authorizeTarget($request, (int) $homework->school_class_id, $homework->section_id);

        $sessionId = $this->sessionId($request);

        return view('academic.homework.edit', [
            'homework' => $homework,
            'sessionId' => $sessionId,
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'sections' => $this->sectionsFor($request, $sessionId),
            'subjects' => Subject::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Homework $homework, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($homework->academic_session_id === $this->sessionId($request), 404);
        abort_unless($homework->status === Homework::STATUS_DRAFT, 403);

        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'due_on' => ['required', 'date'],
        ]);

        $this->authorizeTarget($request, (int) $homework->school_class_id, $homework->section_id);
        $this->authorizeTarget($request, (int) $data['school_class_id'], $data['section_id'] ?? null);

        $old = $homework->only(array_keys($data));
        $homework->update($data);

        $auditLogger->log('academic', 'homework.update', $homework, $old, $homework->fresh()->only(array_keys($old)));

        return redirect()->route('homework.index')->with('success', 'Homework draft updated.');
    }

    public function publish(Request $request, Homework $homework, HomeworkService $homeworkService): RedirectResponse
    {
        abort_unless($homework->academic_session_id === $this->sessionId($request), 404);

        $this->authorizeTarget($request, (int) $homework->school_class_id, $homework->section_id);

        try {
            $homeworkService->publish($homework);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Homework published.');
    }

    /** A teacher is offered only their allocated sections. */
    private function sectionsFor(Request $request, int $sessionId): Collection
    {
        $scope = app(AccessScope::class);

        return Section::query()
            ->with('schoolClass')
            ->where('academic_session_id', $sessionId)
            ->when(! $scope->seesWholeSchool($request->user()), fn ($q) => $q->whereIn('id', $scope->sectionIds($request->user())))
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();
    }

    /** A teacher may only set work for a section allocated to them. */
    private function authorizeTarget(Request $request, int $classId, mixed $sectionId): void
    {
        $scope = app(AccessScope::class);

        if (! $sectionId) {
            abort_unless($scope->seesWholeSchool($request->user()), 403, 'Choose one of your sections.');

            return;
        }

        abort_unless(Section::query()->whereKey($sectionId)->where('school_class_id', $classId)->exists(), 422, 'That section does not belong to the class.');
        abort_unless($scope->seesWholeSchool($request->user()) || in_array((int) $sectionId, $scope->sectionIds($request->user()), true), 403);
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
