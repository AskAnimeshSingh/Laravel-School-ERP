<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(Request $request): View
    {
        $sessionId = $request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id');

        return view('academic.classes.index', [
            'classes' => SchoolClass::query()->orderBy('sort_order')->withCount([
                'sections' => fn ($q) => $q->where('academic_session_id', $sessionId),
            ])->get(),
            'sections' => Section::query()
                ->with(['schoolClass', 'academicSession'])
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->orderBy('school_class_id')
                ->orderBy('name')
                ->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'sessionId' => $sessionId,
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:school_classes,code'],
            'name' => ['required', 'string', 'max:80'],
            'name_hi' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $class = SchoolClass::query()->create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        $auditLogger->log('academic', 'class.create', $class);

        return back()->with('success', 'Class created.');
    }

    public function update(Request $request, SchoolClass $schoolClass, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'name_hi' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $schoolClass->only(['name', 'name_hi', 'is_active']);

        $schoolClass->update([
            'name' => $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $auditLogger->log('academic', 'class.update', $schoolClass, $old, $schoolClass->fresh()->only(array_keys($old)));

        return back()->with('success', 'Class updated.');
    }
}
