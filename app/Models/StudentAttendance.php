<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_id',
    'academic_session_id',
    'school_class_id',
    'section_id',
    'attendance_date',
    'status',
    'marked_by',
    'submitted_at',
    'locked_at',
    'remarks',
])]
class StudentAttendance extends Model
{
    public const PRESENT = 'present';

    public const ABSENT = 'absent';

    public const LATE = 'late';

    public const LEAVE = 'leave';

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }
}
