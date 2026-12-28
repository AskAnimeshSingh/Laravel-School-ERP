<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\EnquiryDocument;
use App\Models\Student;
use App\Models\User;
use App\Notifications\DispatchInAppNotification;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnquiryApplicationService
{
    public function __construct(
        private PublicUploadService $uploads,
        private StudentDuplicateDetector $duplicates,
        private AdmissionService $admissions,
        private FeeStructureService $feeStructures,
        private FeeEstimateService $feeEstimates,
        private AuditLogger $auditLogger,
    ) {}

    public function nextEnquiryNo(): string
    {
        $prefix = 'ENQ'.now('Asia/Kolkata')->format('ymd').'-';
        $count = Enquiry::query()->whereDate('created_at', now('Asia/Kolkata')->toDateString())->count() + 1;

        return $prefix.str_pad((string) $count, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(array $data, User $actor): Enquiry
    {
        $enquiry = Enquiry::query()->create([
            'enquiry_no' => $this->nextEnquiryNo(),
            'student_name' => 'Draft applicant',
            'source' => $data['source'] ?? null,
            'notes' => $data['notes'] ?? null,
            'academic_session_id' => $data['academic_session_id'],
            'status' => Enquiry::STATUS_NEW,
            'workflow_stage' => Enquiry::STAGE_ENQUIRY,
            'application_step' => 1,
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log('admissions', 'enquiry.create', $enquiry);

        return $enquiry;
    }

    /**
     * @return array<string, mixed>
     */
    public function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => [
                'source' => ['required', 'string', 'in:walk-in,phone,referral,online'],
                'academic_session_id' => ['required', 'exists:academic_sessions,id'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ],
            2 => [
                'first_name' => ['nullable', 'string', 'max:80'],
                'middle_name' => ['nullable', 'string', 'max:80'],
                'last_name' => ['nullable', 'string', 'max:80'],
                'student_name' => ['nullable', 'string', 'max:120'],
                'date_of_birth' => ['required', 'date'],
                'gender' => ['required', 'string', 'in:male,female,other'],
                'blood_group' => ['nullable', 'string', 'max:10'],
                'religion' => ['nullable', 'string', 'max:40'],
                'category' => ['nullable', 'string', 'max:40'],
                'aadhaar_last4' => ['nullable', 'digits:4'],
                'previous_school' => ['nullable', 'string', 'max:180'],
                'photo' => ['nullable', 'image', 'max:2048'],
            ],
            3 => [
                'father_name' => ['nullable', 'string', 'max:120'],
                'father_mobile' => ['nullable', 'string', 'max:20'],
                'mother_name' => ['nullable', 'string', 'max:120'],
                'mother_mobile' => ['nullable', 'string', 'max:20'],
                'guardian_name' => ['required', 'string', 'max:120'],
                'guardian_mobile' => ['required', 'string', 'max:20'],
                'guardian_email' => ['nullable', 'email', 'max:120'],
                'guardian_relation' => ['required', 'string', 'max:40'],
                'emergency_contact_name' => ['required', 'string', 'max:120'],
                'emergency_contact_mobile' => ['required', 'string', 'max:20'],
                'emergency_contact_relation' => ['required', 'string', 'max:40'],
            ],
            4 => [
                'academic_session_id' => ['required', 'exists:academic_sessions,id'],
                'school_class_id' => ['required', 'exists:school_classes,id'],
                'section_id' => ['nullable', 'exists:sections,id'],
                'address' => ['required', 'string', 'max:500'],
                'village_city' => ['nullable', 'string', 'max:120'],
                'district' => ['nullable', 'string', 'max:120'],
                'state' => ['nullable', 'string', 'max:120'],
                'pincode' => ['nullable', 'string', 'max:10'],
                'optional_fee_head_ids' => ['nullable', 'array'],
                'optional_fee_head_ids.*' => ['integer', 'exists:fee_heads,id'],
            ],
            5 => [
                'birth_certificate' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
                'aadhaar' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
                'applicant_photo' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
                'transfer_certificate' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
                'other_document' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
                'other_title' => ['nullable', 'string', 'max:120'],
            ],
            6 => [
                'force_create' => ['nullable', 'boolean'],
                'confirm_submit' => ['required', 'accepted'],
            ],
            default => [],
        };
    }

    public function saveStep(Enquiry $enquiry, int $step, Request $request, User $actor): Enquiry
    {
        abort_unless($enquiry->canEditApplication(), 403, 'This application has been submitted and can no longer be edited.');

        $data = $request->validate($this->rulesForStep($step));

        if ($step === 2) {
            if (empty($data['student_name']) && empty($data['first_name'])) {
                throw ValidationException::withMessages([
                    'first_name' => 'Enter applicant name or first name.',
                ]);
            }
            $data['student_name'] = $data['student_name'] ?? $this->composeStudentName(
                $data['first_name'] ?? null,
                $data['middle_name'] ?? null,
                $data['last_name'] ?? null,
            );
            if ($request->hasFile('photo')) {
                $data['photo_path'] = $this->uploads->store(
                    $request->file('photo'),
                    'enquiries/'.$enquiry->enquiry_no.'/photo',
                );
            }
            unset($data['photo']);
        }

        if ($step === 4) {
            $estimate = $this->feeEstimates->forClassAndSession(
                (int) $data['school_class_id'],
                (int) $data['academic_session_id'],
            );
            $estimate['selected_optional_head_ids'] = array_map('intval', $data['optional_fee_head_ids'] ?? []);
            $data['fee_estimate_snapshot'] = $estimate;
            unset($data['optional_fee_head_ids']);
        }

        if ($step === 5) {
            $this->storeStepDocuments($enquiry, $request, $actor);

            $hasBirthCertificate = $enquiry->documents()
                ->where('doc_type', 'birth_certificate')
                ->exists();

            if (! $hasBirthCertificate) {
                throw ValidationException::withMessages([
                    'birth_certificate' => 'Birth certificate is required before continuing.',
                ]);
            }

            unset($data['birth_certificate'], $data['aadhaar'], $data['applicant_photo'], $data['transfer_certificate'], $data['other_document'], $data['other_title']);
        }

        if ($step === 6) {
            return $this->submitApplication($enquiry, $actor, (bool) ($data['force_create'] ?? false));
        }

        unset($data['force_create'], $data['confirm_submit'], $data['optional_fee_head_ids']);

        $nextStep = min($step + 1, 6);
        $enquiry->fill($data);
        $enquiry->application_step = max($enquiry->application_step, $nextStep);
        $enquiry->save();

        $this->auditLogger->log('admissions', 'enquiry.application_step', $enquiry, null, [
            'step' => $step,
        ]);

        return $enquiry->fresh();
    }

    public function submitApplication(Enquiry $enquiry, User $actor, bool $forceCreate = false): Enquiry
    {
        abort_unless($enquiry->canEditApplication(), 403, 'This application has already been submitted.');

        $missing = array_keys(array_filter([
            'date of birth' => blank($enquiry->date_of_birth),
            'gender' => blank($enquiry->gender),
            'guardian name' => blank($enquiry->guardian_name),
            'guardian mobile' => blank($enquiry->guardian_mobile),
            'class' => blank($enquiry->school_class_id),
            'birth certificate' => ! $enquiry->documents()->where('doc_type', 'birth_certificate')->exists(),
        ]));

        if ($enquiry->application_step < 5 || $missing !== []) {
            throw ValidationException::withMessages([
                'confirm_submit' => 'Complete all wizard steps before submitting.'.($missing ? ' Missing: '.implode(', ', $missing).'.' : ''),
            ]);
        }

        $name = $enquiry->displayStudentName();
        $dob = $enquiry->date_of_birth?->format('Y-m-d');
        $mobile = $enquiry->guardian_mobile;

        $dupStudents = $this->duplicates->findStudents($name, $dob, $mobile);
        $dupEnquiries = $this->duplicates->findEnquiries($name, $dob, $mobile, $enquiry->id);

        if (($dupStudents->isNotEmpty() || $dupEnquiries->isNotEmpty()) && ! $forceCreate) {
            throw ValidationException::withMessages([
                'confirm_submit' => 'Possible duplicate records found. Confirm to submit anyway.',
            ]);
        }

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_APPLICATION_SUBMITTED,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_APPLICATION_SUBMITTED),
            'application_step' => 6,
            'submitted_at' => now(),
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.application_submit', $enquiry);

        return $enquiry->fresh();
    }

    public function officeCheck(Enquiry $enquiry, User $actor): Enquiry
    {
        abort_unless($enquiry->workflow_stage === Enquiry::STAGE_APPLICATION_SUBMITTED, 422);

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_OFFICE_CHECKED,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_OFFICE_CHECKED),
            'office_checked_at' => now(),
            'office_checked_by' => $actor->id,
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.office_check', $enquiry);

        return $enquiry->fresh();
    }

    public function verifyDocuments(Enquiry $enquiry, User $actor): Enquiry
    {
        abort_unless($enquiry->workflow_stage === Enquiry::STAGE_OFFICE_CHECKED, 422);

        $enquiry->documents()->update(['is_verified' => true]);

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_DOCUMENTS_VERIFIED,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_DOCUMENTS_VERIFIED),
            'documents_verified_at' => now(),
            'documents_verified_by' => $actor->id,
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.documents_verified', $enquiry);

        return $enquiry->fresh();
    }

    public function moveToPrincipalReview(Enquiry $enquiry, User $actor): Enquiry
    {
        abort_unless($enquiry->workflow_stage === Enquiry::STAGE_DOCUMENTS_VERIFIED, 422);

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_PRINCIPAL_REVIEW,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_PRINCIPAL_REVIEW),
            'reviewed_at' => now(),
            'reviewed_by' => $actor->id,
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.principal_review', $enquiry);

        return $enquiry->fresh();
    }

    public function moveWaitingList(Enquiry $enquiry, User $actor, ?string $notes = null): Enquiry
    {
        abort_unless(in_array($enquiry->workflow_stage, [
            Enquiry::STAGE_PRINCIPAL_REVIEW,
            Enquiry::STAGE_DOCUMENTS_VERIFIED,
        ], true), 422);

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_WAITING_LIST,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_WAITING_LIST),
            'waiting_listed_at' => now(),
            'decision_notes' => $notes,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.waiting_list', $enquiry);

        return $enquiry->fresh();
    }

    public function approve(Enquiry $enquiry, User $actor, ?string $notes = null): Enquiry
    {
        $stages = [Enquiry::STAGE_DOCUMENTS_VERIFIED, Enquiry::STAGE_PRINCIPAL_REVIEW, Enquiry::STAGE_WAITING_LIST];

        // Management may take an exceptional admission ahead of the office checks.
        if ($actor->isManagement()) {
            $stages = [...$stages, Enquiry::STAGE_APPLICATION_SUBMITTED, Enquiry::STAGE_OFFICE_CHECKED];
        }

        abort_unless(in_array($enquiry->workflow_stage, $stages, true), 422, 'The documents must be verified before this application can be approved.');

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_APPROVED,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_APPROVED),
            'decision_notes' => $notes,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.approve', $enquiry);

        return $enquiry->fresh();
    }

    public function reject(Enquiry $enquiry, User $actor, string $reason): Enquiry
    {
        abort_if($enquiry->student_id !== null || in_array($enquiry->workflow_stage, [Enquiry::STAGE_ADMITTED, Enquiry::STAGE_REJECTED], true), 422, 'This application is already closed.');

        $enquiry->forceFill([
            'workflow_stage' => Enquiry::STAGE_REJECTED,
            'status' => Enquiry::statusForStage(Enquiry::STAGE_REJECTED),
            'rejection_reason' => $reason,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ])->save();

        $this->auditLogger->log('admissions', 'enquiry.reject', $enquiry);

        return $enquiry->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function admit(Enquiry $enquiry, array $payload, User $actor): Student
    {
        abort_unless($enquiry->canAdmit(), 422, 'Only an approved application can be admitted, and only once.');

        return DB::transaction(function () use ($enquiry, $payload, $actor): Student {
            $payload = array_merge($this->enquiryToAdmissionPayload($enquiry), $payload);

            $student = $this->admissions->admitFromEnquiry($enquiry, $payload, $actor);

            $plan = $this->feeEstimates->publishedPlanFor(
                (int) $student->school_class_id,
                (int) $student->academic_session_id,
            );

            if ($plan) {
                $optionalIds = array_map(
                    'intval',
                    $enquiry->fee_estimate_snapshot['selected_optional_head_ids'] ?? $payload['optional_fee_head_ids'] ?? [],
                );
                $this->feeStructures->ensureAccountAndInvoices($student, $plan, $optionalIds);
            }

            $primaryGuardian = $student->guardians()->with('user')->wherePivot('is_primary', true)->first();
            if ($primaryGuardian?->user) {
                $primaryGuardian->user->notify(new DispatchInAppNotification(
                    'Admission confirmed',
                    $student->fullName().' has been admitted with admission no. '.$student->admission_no.'.',
                    'admission.completed',
                    ['student_id' => $student->id, 'admission_no' => $student->admission_no],
                ));
            }

            $enquiry->forceFill([
                'workflow_stage' => Enquiry::STAGE_ADMITTED,
                'status' => Enquiry::statusForStage(Enquiry::STAGE_ADMITTED),
            ])->save();

            $this->auditLogger->log('admissions', 'enquiry.admitted', $student, null, [
                'enquiry_no' => $enquiry->enquiry_no,
            ]);

            return $student;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function enquiryToAdmissionPayload(Enquiry $enquiry): array
    {
        return [
            'student_name' => $enquiry->displayStudentName(),
            'first_name' => $enquiry->first_name,
            'middle_name' => $enquiry->middle_name,
            'last_name' => $enquiry->last_name,
            'date_of_birth' => $enquiry->date_of_birth?->format('Y-m-d'),
            'gender' => $enquiry->gender,
            'blood_group' => $enquiry->blood_group,
            'religion' => $enquiry->religion,
            'category' => $enquiry->category,
            'aadhaar_last4' => $enquiry->aadhaar_last4,
            'academic_session_id' => $enquiry->academic_session_id,
            'school_class_id' => $enquiry->school_class_id,
            'section_id' => $enquiry->section_id,
            'previous_school' => $enquiry->previous_school,
            'address' => $enquiry->address,
            'address_line' => $enquiry->address,
            'village_city' => $enquiry->village_city,
            'district' => $enquiry->district,
            'state' => $enquiry->state,
            'pincode' => $enquiry->pincode,
            'photo_path' => $enquiry->photo_path,
            'guardian_name' => $enquiry->guardian_name,
            'guardian_mobile' => $enquiry->guardian_mobile,
            'guardian_email' => $enquiry->guardian_email,
            'guardian_relation' => $enquiry->guardian_relation,
            'father_name' => $enquiry->father_name,
            'father_mobile' => $enquiry->father_mobile,
            'mother_name' => $enquiry->mother_name,
            'mother_mobile' => $enquiry->mother_mobile,
            'emergency_contact_name' => $enquiry->emergency_contact_name,
            'emergency_contact_mobile' => $enquiry->emergency_contact_mobile,
            'emergency_contact_relation' => $enquiry->emergency_contact_relation,
        ];
    }

    private function composeStudentName(?string $first, ?string $middle, ?string $last): string
    {
        return trim(implode(' ', array_filter([$first, $middle, $last])));
    }

    private function storeStepDocuments(Enquiry $enquiry, Request $request, User $actor): void
    {
        $map = [
            'birth_certificate' => 'birth_certificate',
            'aadhaar' => 'aadhaar',
            'applicant_photo' => 'photo',
            'transfer_certificate' => 'transfer_certificate',
            'other_document' => 'other',
        ];

        foreach ($map as $field => $docType) {
            if (! $request->hasFile($field)) {
                continue;
            }

            /** @var UploadedFile $file */
            $file = $request->file($field);
            $path = $this->uploads->store($file, 'enquiries/'.$enquiry->enquiry_no);

            EnquiryDocument::query()->create([
                'enquiry_id' => $enquiry->id,
                'doc_type' => $docType,
                'title' => $docType === 'other'
                    ? ($request->input('other_title') ?: 'Other document')
                    : str_replace('_', ' ', $docType),
                'path' => $path,
                'uploaded_by' => $actor->id,
            ]);
        }

        $enquiry->application_step = max($enquiry->application_step, 6);
        $enquiry->save();
    }
}
