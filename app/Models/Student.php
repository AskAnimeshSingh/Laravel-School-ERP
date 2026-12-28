<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'admission_no',
    'first_name',
    'middle_name',
    'last_name',
    'date_of_birth',
    'gender',
    'admission_date',
    'academic_session_id',
    'school_class_id',
    'section_id',
    'blood_group',
    'religion',
    'category',
    'aadhaar_last4',
    'previous_school',
    'address_line',
    'village_city',
    'district',
    'state',
    'pincode',
    'photo_path',
    'emergency_contact_name',
    'emergency_contact_mobile',
    'emergency_contact_relation',
    'withdrawal_date',
    'withdrawal_reason',
    'transfer_to_school',
    'status',
    'archived_at',
    'notes',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admission_date' => 'date',
            'archived_at' => 'datetime',
            'withdrawal_date' => 'date',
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

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardian')
            ->withPivot('is_primary');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function feeAccounts(): HasMany
    {
        return $this->hasMany(StudentFeeAccount::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(StudentCorrectionRequest::class);
    }

    /**
     * Places the student in a class for a session and keeps one enrollment row per session,
     * so earlier years stay as they were.
     */
    public function enroll(int $sessionId, int $classId, ?int $sectionId): void
    {
        $this->enrollments()
            ->where('status', 'active')
            ->where('academic_session_id', '!=', $sessionId)
            ->update(['status' => 'completed']);

        $enrollment = $this->enrollments()->firstOrNew(['academic_session_id' => $sessionId]);
        $enrollment->fill([
            'school_class_id' => $classId,
            'section_id' => $sectionId,
            'status' => 'active',
            'enrolled_on' => $enrollment->enrolled_on ?? now('Asia/Kolkata')->toDateString(),
        ])->save();

        $this->forceFill([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'section_id' => $sectionId,
        ])->save();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? asset($this->photo_path) : null;
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived' || $this->archived_at !== null;
    }
}
