<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Section;
use App\Models\TeacherAllocation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherAllocationController extends Controller
{
    public function index(Request $request): View
    {
        $sessionId = (int) ($request->session()->get('academic_session_id') ?? AcademicSession::query()->current()->value('id'));

        return view('academic.classes.allocations', [
            'sections' => Section::query()->with('schoolClass')->where('academic_session_id', $sessionId)->orderBy('school_class_id')->orderBy('name')->get(),
            'allocations' => TeacherAllocation::query()->with('user')->where('academic_session_id', $sessionId)->where('is_active', true)->get()->groupBy('section_id'),
            'teachers' => User::query()->where('is_active', true)->whereHas('role', fn ($q) => $q->where('code', 'teacher'))->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'user_id' => ['required', 'exists:users,id'],
            'is_class_teacher' => ['sometimes', 'boolean'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        if (! User::query()->findOrFail($data['user_id'])->hasRole('teacher')) {
            return back()->with('error', 'Only teacher accounts can be allocated.');
        }

        DB::transaction(function () use ($data, $section, $request, $auditLogger): void {
            if ($request->boolean('is_class_teacher')) {
                TeacherAllocation::query()->where('section_id', $section->id)->update(['is_class_teacher' => false]);
            }

            $allocation = TeacherAllocation::query()->updateOrCreate(
                ['user_id' => $data['user_id'], 'academic_session_id' => $section->academic_session_id, 'section_id' => $section->id],
                ['school_class_id' => $section->school_class_id, 'is_class_teacher' => $request->boolean('is_class_teacher'), 'is_active' => true],
            );

            $auditLogger->log('academic', 'teacher.allocate', $allocation, null, $allocation->only(['user_id', 'section_id', 'is_class_teacher']));
        });

        return back()->with('success', 'Teacher allocated.');
    }

    public function destroy(TeacherAllocation $allocation, AuditLogger $auditLogger): RedirectResponse
    {
        $allocation->update(['is_active' => false, 'is_class_teacher' => false]);
        $auditLogger->log('academic', 'teacher.remove', $allocation);

        return back()->with('success', 'Allocation removed.');
    }
}
