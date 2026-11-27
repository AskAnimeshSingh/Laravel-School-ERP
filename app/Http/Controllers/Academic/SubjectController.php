<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:80'],
            'name_hi' => ['nullable', 'string', 'max:80'],
            'school_class_ids' => ['nullable', 'array'],
            'school_class_ids.*' => ['integer', 'exists:school_classes,id'],
        ]);

        $subject = Subject::query()->create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'is_active' => true,
        ]);

        if (! empty($data['school_class_ids'])) {
            $subject->schoolClasses()->sync($data['school_class_ids']);
        }

        $auditLogger->log('academic', 'subject.create', $subject);

        return back()->with('success', 'Subject created.');
    }

    public function update(Request $request, Subject $subject, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'name_hi' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $subject->only(['name', 'name_hi', 'is_active']);

        $subject->update([
            'name' => $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $auditLogger->log('academic', 'subject.update', $subject, $old, $subject->fresh()->only(array_keys($old)));

        return back()->with('success', 'Subject updated.');
    }
}
