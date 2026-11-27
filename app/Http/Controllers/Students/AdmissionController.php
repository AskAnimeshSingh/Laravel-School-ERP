<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Services\EnquiryApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdmissionController extends Controller
{
    public function store(Request $request, Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        abort_unless(
            auth()->user()?->hasAnyPermission('admissions.approve', 'students.create') || auth()->user()?->isManagement(),
            403
        );

        $data = $request->validate([
            'academic_session_id' => ['nullable', 'exists:academic_sessions,id'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'admission_date' => ['nullable', 'date'],
            'create_parent_login' => ['nullable', 'boolean'],
            'optional_fee_head_ids' => ['nullable', 'array'],
            'optional_fee_head_ids.*' => ['integer', 'exists:fee_heads,id'],
        ]);

        if (! $enquiry->canAdmit()) {
            return back()->withErrors(['enquiry' => 'This application cannot be admitted in its current stage.']);
        }

        $student = $applications->admit($enquiry, $data, $request->user());

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student admitted with admission no. '.$student->admission_no);
    }
}
