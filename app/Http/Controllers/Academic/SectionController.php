<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'name' => ['required', 'string', 'max:20'],
            'name_hi' => ['nullable', 'string', 'max:40'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $section = Section::query()->create([
            ...$data,
            'name' => strtoupper($data['name']),
            'is_active' => true,
        ]);

        $auditLogger->log('academic', 'section.create', $section);

        return back()->with('success', 'Section created.');
    }

    public function update(Request $request, Section $section, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'name_hi' => ['nullable', 'string', 'max:40'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $section->only(['name', 'name_hi', 'capacity', 'is_active']);

        $section->update([
            'name' => strtoupper($data['name']),
            'name_hi' => $data['name_hi'] ?? null,
            'capacity' => $data['capacity'] ?? $section->capacity,
            'is_active' => $request->boolean('is_active'),
        ]);

        $auditLogger->log('academic', 'section.update', $section, $old, $section->fresh()->only(array_keys($old)));

        return back()->with('success', 'Section updated.');
    }
}
