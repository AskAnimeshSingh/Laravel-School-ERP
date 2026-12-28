<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\FeeAdjustment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCorrectionRequest;
use App\Models\StudentDocument;
use App\Services\AccessScope;
use App\Services\AccountService;
use App\Services\AdmissionService;
use App\Services\AuditLogger;
use App\Services\FeeEstimateService;
use App\Services\FeeStructureService;
use App\Services\PublicUploadService;
use App\Support\Csv;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = app(AccessScope::class)->students(Student::query(), $request->user())
            ->with(['schoolClass', 'section', 'academicSession'])
            ->when($request->string('q')->toString(), function ($q, $term): void {
                $q->where(function ($inner) use ($term): void {
                    $inner->where('admission_no', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%");
                });
            })
            ->when($request->integer('school_class_id'), fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($request->integer('section_id'), fn ($q, $id) => $q->where('section_id', $id))
            ->when($request->string('status')->toString() ?: 'active', fn ($q, $status) => $q->where('status', $status))
            ->orderBy('admission_no')
            ->paginate(25)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'sections' => Section::query()->with('schoolClass')->orderBy('name')->get(),
        ]);
    }

    public function create(FeeEstimateService $estimates): View
    {
        $sessionId = AcademicSession::query()->current()->value('id');
        $classes = SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get();
        $defaultClassId = (int) old('school_class_id', $classes->first()?->id);
        $estimate = ($defaultClassId && $sessionId)
            ? $estimates->forClassAndSession($defaultClassId, (int) $sessionId)
            : null;

        return view('students.create', [
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'classes' => $classes,
            'sections' => Section::query()
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->with('schoolClass')
                ->orderBy('school_class_id')
                ->orderBy('name')
                ->get(),
            'estimate' => $estimate,
        ]);
    }

    public function store(
        Request $request,
        AdmissionService $admissionService,
        PublicUploadService $uploads,
        FeeEstimateService $estimates,
        FeeStructureService $feeStructures,
    ): RedirectResponse {
        $data = $request->validate([
            'student_name' => ['nullable', 'string', 'max:120'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'string', 'max:20'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'religion' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:40'],
            'aadhaar_last4' => ['nullable', 'digits:4'],
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'admission_date' => ['nullable', 'date'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'guardian_mobile' => ['required', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:120'],
            'guardian_relation' => ['required', 'string', 'max:40'],
            'father_name' => ['nullable', 'string', 'max:120'],
            'father_mobile' => ['nullable', 'string', 'max:20'],
            'mother_name' => ['nullable', 'string', 'max:120'],
            'mother_mobile' => ['nullable', 'string', 'max:20'],
            'emergency_contact_name' => ['required', 'string', 'max:120'],
            'emergency_contact_mobile' => ['required', 'string', 'max:20'],
            'emergency_contact_relation' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:500'],
            'address_line' => ['nullable', 'string', 'max:500'],
            'village_city' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'previous_school' => ['nullable', 'string', 'max:180'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'create_parent_login' => ['nullable', 'boolean'],
            'optional_fee_head_ids' => ['nullable', 'array'],
            'optional_fee_head_ids.*' => ['integer', 'exists:fee_heads,id'],
        ]);

        if (empty($data['student_name']) && empty($data['first_name'])) {
            return back()->withInput()->withErrors(['student_name' => 'Enter student name or first name.']);
        }

        $data['student_name'] = $data['student_name'] ?? trim(implode(' ', array_filter([
            $data['first_name'] ?? null,
            $data['middle_name'] ?? null,
            $data['last_name'] ?? null,
        ])));

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $uploads->store(
                $request->file('photo'),
                'students/direct/'.now()->format('Ymd'),
            );
        }
        unset($data['photo']);

        $optionalIds = array_map('intval', $data['optional_fee_head_ids'] ?? []);
        unset($data['optional_fee_head_ids']);

        $student = $admissionService->admitDirect($data, $request->user());

        $plan = $estimates->publishedPlanFor(
            (int) $student->school_class_id,
            (int) $student->academic_session_id,
        );

        if ($plan) {
            $feeStructures->ensureAccountAndInvoices($student, $plan, $optionalIds);
        }

        $message = 'Student admitted with admission no. '.$student->admission_no;
        $message .= $plan
            ? '. Fee account and year invoices created from published plan.'
            : '. No published fee plan for this class — create/publish one under Fees.';

        return redirect()
            ->route('students.show', ['student' => $student, 'tab' => 'fees'])
            ->with('success', $message);
    }

    public function show(Student $student): View
    {
        abort_unless(app(AccessScope::class)->canSeeStudent(auth()->user(), $student), 403);

        $student->load([
            'schoolClass',
            'section',
            'academicSession',
            'guardians.user',
            'enrollments.academicSession',
            'enrollments.schoolClass',
            'enrollments.section',
            'documents',
            'feeAccounts.feePlan',
            'correctionRequests.requester',
        ]);

        $tab = request()->string('tab')->toString() ?: 'profile';

        $scholarships = FeeAdjustment::query()
            ->where('student_id', $student->id)
            ->where('type', FeeAdjustment::TYPE_SCHOLARSHIP)
            ->latest()
            ->limit(50)
            ->get();

        $auditLogs = AuditLog::query()
            ->where('auditable_type', Student::class)
            ->where('auditable_id', $student->id)
            ->latest('created_at')
            ->limit(50)
            ->get();

        $sensitiveFields = config('students.sensitive_fields', []);

        return view('students.show', compact('student', 'tab', 'scholarships', 'auditLogs', 'sensitiveFields'));
    }

    public function edit(Student $student): View
    {
        $student->load('guardians');

        $primaryGuardian = $student->guardians()->wherePivot('is_primary', true)->first()
            ?? $student->guardians->first();

        return view('students.edit', [
            'student' => $student,
            'primaryGuardian' => $primaryGuardian,
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'sections' => Section::query()
                ->when($student->academic_session_id, fn ($q) => $q->where('academic_session_id', $student->academic_session_id))
                ->when($student->school_class_id, fn ($q) => $q->where('school_class_id', $student->school_class_id))
                ->with('schoolClass')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, Student $student, AuditLogger $auditLogger, PublicUploadService $uploads): RedirectResponse
    {
        $data = $request->validate([
            'middle_name' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:20'],
            'academic_session_id' => ['nullable', 'exists:academic_sessions,id'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'religion' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:40'],
            'previous_school' => ['nullable', 'string', 'max:180'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'village_city' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_mobile' => ['nullable', 'string', 'max:20'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_mobile' => ['nullable', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:120'],
        ]);

        if (! empty($data['section_id']) && ! empty($data['school_class_id']) && ! empty($data['academic_session_id'])) {
            $section = Section::query()->findOrFail($data['section_id']);
            if ((int) $section->school_class_id !== (int) $data['school_class_id']
                || (int) $section->academic_session_id !== (int) $data['academic_session_id']) {
                return back()
                    ->withInput()
                    ->withErrors(['section_id' => 'Selected section does not match class and session.']);
            }
        }

        $old = $student->only(array_keys($data));

        if ($request->hasFile('photo')) {
            $path = $uploads->store(
                $request->file('photo'),
                'students/'.$student->admission_no.'/photo',
            );
            if ($student->photo_path) {
                $uploads->delete($student->photo_path);
            }
            $data['photo_path'] = $path;
        }

        unset($data['photo'], $data['guardian_name'], $data['guardian_mobile'], $data['guardian_email']);

        DB::transaction(function () use ($student, $data): void {
            $student->update(Arr::except($data, ['academic_session_id', 'school_class_id', 'section_id']));

            $sessionId = $data['academic_session_id'] ?? $student->academic_session_id;
            $classId = $data['school_class_id'] ?? $student->school_class_id;
            $sectionId = array_key_exists('section_id', $data) ? $data['section_id'] : $student->section_id;

            if ($sessionId && $classId) {
                $student->enroll((int) $sessionId, (int) $classId, $sectionId ? (int) $sectionId : null);
            }
        });

        $primary = $student->guardians()->wherePivot('is_primary', true)->first()
            ?? $student->guardians()->first();

        if ($primary) {
            $before = $primary->only(['name', 'mobile', 'email']);
            $primary->update(array_filter([
                'name' => $request->input('guardian_name'),
                'mobile' => $request->input('guardian_mobile'),
                'email' => $request->input('guardian_email'),
            ], fn ($value): bool => filled($value)));

            if ($primary->wasChanged()) {
                $auditLogger->log('students', 'guardian.update', $primary, $before, $primary->only(['name', 'mobile', 'email']));
            }
        }

        $auditLogger->log('students', 'update', $student, $old, $student->fresh()->only(array_keys($old)));

        return redirect()->route('students.show', $student)->with('success', 'Permitted fields updated. Sensitive identity changes need a correction request.');
    }

    public function archive(Student $student, AuditLogger $auditLogger): RedirectResponse
    {
        $student->update([
            'status' => 'archived',
            'archived_at' => now(),
        ]);

        $auditLogger->log('students', 'archive', $student);

        return redirect()->route('students.index')->with('success', 'Student archived (not permanently deleted).');
    }

    public function uploadDocument(Request $request, Student $student, PublicUploadService $uploads, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'doc_type' => ['required', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:120'],
            'document' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        $path = $uploads->store(
            $request->file('document'),
            'students/'.$student->admission_no.'/documents',
            ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
        );

        $doc = StudentDocument::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id,
            'doc_type' => $data['doc_type'],
            'title' => $data['title'] ?? $data['doc_type'],
            'file_path' => $path,
            'uploaded_by' => $request->user()->id,
        ]);

        $auditLogger->log('students', 'document.upload', $doc);

        return back()->with('success', 'Document uploaded to public/uploads.');
    }

    public function requestCorrection(Request $request, Student $student, AuditLogger $auditLogger, PublicUploadService $uploads): RedirectResponse
    {
        $allowed = array_keys(config('students.sensitive_fields', []));
        $managementFields = config('students.management_sensitive_fields', []);

        $data = $request->validate([
            'field_key' => ['required', 'string', Rule::in($allowed)],
            'new_value' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:500'],
            'supporting_document' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        $documentPath = null;
        if ($request->hasFile('supporting_document')) {
            $documentPath = $uploads->store(
                $request->file('supporting_document'),
                'students/'.$student->admission_no.'/corrections',
            );
        }

        $oldValue = $student->getAttribute($data['field_key']);
        if ($oldValue instanceof CarbonInterface) {
            $oldValue = $oldValue->format('Y-m-d');
        }

        $correction = StudentCorrectionRequest::query()->create([
            'student_id' => $student->id,
            'field_key' => $data['field_key'],
            'old_value' => (string) $oldValue,
            'new_value' => $data['new_value'],
            'reason' => $data['reason'],
            'document_path' => $documentPath,
            'status' => StudentCorrectionRequest::STATUS_PENDING,
            'requires_management' => in_array($data['field_key'], $managementFields, true),
            'requested_by' => $request->user()->id,
        ]);

        $auditLogger->log('students', 'correction.request', $correction);

        return back()->with('success', 'Correction request submitted for principal / management verification.');
    }

    public function approveCorrection(Student $student, StudentCorrectionRequest $correction, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($correction->student_id === $student->id, 404);
        abort_unless($correction->status === StudentCorrectionRequest::STATUS_PENDING, 422);

        if ($correction->requires_management && ! auth()->user()?->isManagement()) {
            abort(403, 'This field needs management approval.');
        }

        if ((int) $correction->requested_by === (int) auth()->id() && ! auth()->user()?->isManagement()) {
            abort(403, 'You cannot approve your own correction request.');
        }

        if ($correction->field_key === 'admission_no') {
            $exists = Student::query()
                ->where('admission_no', $correction->new_value)
                ->where('id', '!=', $student->id)
                ->exists();

            if ($exists) {
                return back()->withErrors(['correction' => 'Admission number already in use and cannot be reused.']);
            }
        }

        $old = [$correction->field_key => $student->getAttribute($correction->field_key)];

        DB::transaction(function () use ($student, $correction, $old, $auditLogger): void {
            $student->forceFill([
                $correction->field_key => $correction->new_value,
            ])->save();

            $correction->update([
                'status' => StudentCorrectionRequest::STATUS_APPLIED,
                'approved_by' => auth()->id(),
                'applied_at' => now(),
            ]);

            $auditLogger->log(
                'students',
                'correction.apply',
                $student,
                $old,
                [$correction->field_key => $correction->new_value],
                $correction->reason,
            );
        });

        return back()->with('success', 'Sensitive correction verified, applied, and logged.');
    }

    /** Creates (or resets) the parent's portal sign-in and shows the password once. */
    public function guardianLogin(Student $student, Guardian $guardian, AdmissionService $admissions, AccountService $accounts): RedirectResponse
    {
        abort_unless($student->guardians()->whereKey($guardian->id)->exists(), 404);

        $user = $admissions->linkParentUser($guardian, auth()->user());
        abort_unless($user->hasRole('parent'), 422, 'That account belongs to a member of staff.');

        return back()
            ->with('success', 'Parent sign-in: '.$user->email)
            ->with('temporary_password', $accounts->issueTemporaryPassword($user));
    }

    public function corrections(): View
    {
        return view('students.corrections', [
            'corrections' => StudentCorrectionRequest::query()
                ->with(['student', 'requester'])
                ->where('status', StudentCorrectionRequest::STATUS_PENDING)
                ->latest()
                ->paginate(25),
        ]);
    }

    public function rejectCorrection(Student $student, StudentCorrectionRequest $correction, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($correction->student_id === $student->id, 404);
        abort_unless($correction->status === StudentCorrectionRequest::STATUS_PENDING, 422);
        abort_if($correction->requires_management && ! auth()->user()->isManagement(), 403, 'This field needs management.');

        $correction->update(['status' => 'rejected', 'approved_by' => auth()->id()]);
        $auditLogger->log('students', 'correction.reject', $correction);

        return back()->with('success', 'Correction request rejected.');
    }

    public function promote(Request $request, Student $student, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
        ]);

        if (! empty($data['section_id'])) {
            $section = Section::query()->findOrFail($data['section_id']);
            if ((int) $section->school_class_id !== (int) $data['school_class_id']
                || (int) $section->academic_session_id !== (int) $data['academic_session_id']) {
                return back()->withErrors(['section_id' => 'Selected section does not match class and session.']);
            }
        }

        $old = $student->only(['academic_session_id', 'school_class_id', 'section_id']);

        DB::transaction(fn () => $student->enroll(
            (int) $data['academic_session_id'],
            (int) $data['school_class_id'],
            isset($data['section_id']) ? (int) $data['section_id'] : null,
        ));

        $auditLogger->log('students', 'promote', $student, $old, $student->fresh()->only(array_keys($old)));

        return back()->with('success', 'Student promoted. Previous enrollment kept in academic history.');
    }

    public function markInactive(Student $student, AuditLogger $auditLogger): RedirectResponse
    {
        $old = ['status' => $student->status];
        $student->update(['status' => 'inactive']);
        $auditLogger->log('students', 'mark_inactive', $student, $old, ['status' => 'inactive']);

        return back()->with('success', 'Student marked inactive. Record retained.');
    }

    public function withdraw(Request $request, Student $student, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'withdrawal_date' => ['required', 'date'],
            'withdrawal_reason' => ['required', 'string', 'max:255'],
            'transfer_to_school' => ['nullable', 'string', 'max:180'],
        ]);

        $student->update([
            'withdrawal_date' => $data['withdrawal_date'],
            'withdrawal_reason' => $data['withdrawal_reason'],
            'transfer_to_school' => $data['transfer_to_school'] ?? null,
            'status' => 'withdrawn',
        ]);

        $auditLogger->log('students', 'withdraw', $student, null, $data);

        return back()->with('success', 'Withdrawal / transfer recorded. History retained.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'students-'.now('Asia/Kolkata')->format('Ymd-His').'.csv';

        app(AuditLogger::class)->log('students', 'export', null, null, ['filters' => $request->query()]);

        $query = app(AccessScope::class)->students(Student::query(), $request->user())
            ->with(['schoolClass', 'section'])
            ->when($request->string('status')->toString() ?: 'active', fn ($q, $status) => $q->where('status', $status))
            ->orderBy('admission_no');

        return Csv::download(
            $filename,
            ['Admission No', 'Name', 'Class', 'Section', 'DOB', 'Status', 'Admission Date'],
            $query->get()->map(fn (Student $student): array => [
                $student->admission_no,
                $student->fullName(),
                $student->schoolClass?->name,
                $student->section?->name,
                optional($student->date_of_birth)->format('d-m-Y'),
                $student->status,
                optional($student->admission_date)->format('d-m-Y'),
            ]),
        );
    }
}
