<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_session_id',
    'name',
    'name_hi',
    'exam_type',
    'starts_on',
    'ends_on',
    'status',
    'uses_descriptive_grades',
    'created_by',
    'published_at',
])]
class Examination extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_MARKS_ENTRY = 'marks_entry';

    public const STATUS_PENDING_PUBLISH = 'pending_publish';

    public const STATUS_PUBLISHED = 'published';

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'uses_descriptive_grades' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examSubjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class, 'examination_id');
    }

    public function marksEntries(): HasMany
    {
        return $this->hasMany(MarksEntry::class, 'examination_id');
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class, 'examination_id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
