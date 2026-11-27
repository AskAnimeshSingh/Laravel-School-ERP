<?php

namespace App\Models;

use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'enquiry_no',
    'student_name',
    'first_name',
    'middle_name',
    'last_name',
    'date_of_birth',
    'gender',
    'blood_group',
    'religion',
    'category',
    'aadhaar_last4',
    'photo_path',
    'academic_session_id',
    'school_class_id',
    'section_id',
    'guardian_name',
    'guardian_mobile',
    'guardian_email',
    'guardian_relation',
    'father_name',
    'father_mobile',
    'mother_name',
    'mother_mobile',
    'emergency_contact_name',
    'emergency_contact_mobile',
    'emergency_contact_relation',
    'address',
    'village_city',
    'district',
    'state',
    'pincode',
    'previous_school',
    'source',
    'status',
    'application_step',
    'workflow_stage',
    'notes',
    'fee_estimate_snapshot',
    'rejection_reason',
    'decision_notes',
    'created_by',
    'reviewed_by',
    'reviewed_at',
    'office_checked_at',
    'office_checked_by',
    'documents_verified_at',
    'documents_verified_by',
    'submitted_at',
    'waiting_listed_at',
    'student_id',
])]
class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    public const STATUS_NEW = 'new';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_WAITING = 'waiting_list';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ADMITTED = 'admitted';

    public const STAGE_ENQUIRY = 'enquiry';

    public const STAGE_APPLICATION_SUBMITTED = 'application_submitted';

    public const STAGE_OFFICE_CHECKED = 'office_checked';

    public const STAGE_DOCUMENTS_VERIFIED = 'documents_verified';

    public const STAGE_PRINCIPAL_REVIEW = 'principal_review';

    public const STAGE_WAITING_LIST = 'waiting_list';

    public const STAGE_APPROVED = 'approved';

    public const STAGE_REJECTED = 'rejected';

    public const STAGE_ADMITTED = 'admitted';

    /** @var list<string> */
    public const WORKFLOW_STAGES = [
        self::STAGE_ENQUIRY,
        self::STAGE_APPLICATION_SUBMITTED,
        self::STAGE_OFFICE_CHECKED,
        self::STAGE_DOCUMENTS_VERIFIED,
        self::STAGE_PRINCIPAL_REVIEW,
        self::STAGE_WAITING_LIST,
        self::STAGE_APPROVED,
        self::STAGE_REJECTED,
        self::STAGE_ADMITTED,
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'fee_estimate_snapshot' => 'array',
            'reviewed_at' => 'datetime',
            'office_checked_at' => 'datetime',
            'documents_verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'waiting_listed_at' => 'datetime',
            'application_step' => 'integer',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function officeChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'office_checked_by');
    }

    public function documentsVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'documents_verified_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EnquiryDocument::class);
    }

    public function displayStudentName(): string
    {
        $fromParts = trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));

        return $fromParts !== '' ? $fromParts : (string) ($this->student_name ?? 'Applicant');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? asset($this->photo_path) : null;
    }

    public function canEditApplication(): bool
    {
        return $this->workflow_stage === self::STAGE_ENQUIRY && $this->submitted_at === null;
    }

    public function canAdmit(): bool
    {
        if ($this->student_id !== null) {
            return false;
        }

        return in_array($this->workflow_stage, [self::STAGE_APPROVED], true)
            || ($this->status === self::STATUS_APPROVED && $this->workflow_stage !== self::STAGE_REJECTED);
    }

    public static function statusForStage(string $stage): string
    {
        return match ($stage) {
            self::STAGE_ENQUIRY => self::STATUS_NEW,
            self::STAGE_APPLICATION_SUBMITTED,
            self::STAGE_OFFICE_CHECKED,
            self::STAGE_DOCUMENTS_VERIFIED,
            self::STAGE_PRINCIPAL_REVIEW => self::STATUS_UNDER_REVIEW,
            self::STAGE_WAITING_LIST => self::STATUS_WAITING,
            self::STAGE_APPROVED => self::STATUS_APPROVED,
            self::STAGE_REJECTED => self::STATUS_REJECTED,
            self::STAGE_ADMITTED => self::STATUS_ADMITTED,
            default => self::STATUS_NEW,
        };
    }

    /**
     * @return list<array{key: string, label: string, at: ?Carbon, by: ?string}>
     */
    public function workflowTimeline(): array
    {
        $events = [
            ['key' => self::STAGE_ENQUIRY, 'label' => 'Enquiry created', 'at' => $this->created_at, 'by' => $this->creator?->name],
            ['key' => self::STAGE_APPLICATION_SUBMITTED, 'label' => 'Application submitted', 'at' => $this->submitted_at, 'by' => null],
            ['key' => self::STAGE_OFFICE_CHECKED, 'label' => 'Office checked details', 'at' => $this->office_checked_at, 'by' => $this->officeChecker?->name],
            ['key' => self::STAGE_DOCUMENTS_VERIFIED, 'label' => 'Documents verified', 'at' => $this->documents_verified_at, 'by' => $this->documentsVerifier?->name],
            ['key' => self::STAGE_PRINCIPAL_REVIEW, 'label' => 'Principal review', 'at' => $this->reviewed_at, 'by' => $this->reviewer?->name],
        ];

        if ($this->workflow_stage === self::STAGE_WAITING_LIST || $this->waiting_listed_at) {
            $events[] = ['key' => self::STAGE_WAITING_LIST, 'label' => 'Waiting list', 'at' => $this->waiting_listed_at, 'by' => $this->reviewer?->name];
        }

        if ($this->workflow_stage === self::STAGE_APPROVED || $this->status === self::STATUS_APPROVED) {
            $events[] = ['key' => self::STAGE_APPROVED, 'label' => 'Approved', 'at' => $this->reviewed_at, 'by' => $this->reviewer?->name];
        }

        if ($this->workflow_stage === self::STAGE_REJECTED || $this->status === self::STATUS_REJECTED) {
            $events[] = ['key' => self::STAGE_REJECTED, 'label' => 'Rejected', 'at' => $this->reviewed_at, 'by' => $this->reviewer?->name];
        }

        if ($this->workflow_stage === self::STAGE_ADMITTED || $this->student_id) {
            $events[] = ['key' => self::STAGE_ADMITTED, 'label' => 'Admission completed', 'at' => $this->updated_at, 'by' => null];
        }

        return $events;
    }
}
