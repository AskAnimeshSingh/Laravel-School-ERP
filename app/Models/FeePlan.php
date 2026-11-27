<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_session_id',
    'school_class_id',
    'name',
    'status',
    'late_fee_type',
    'late_fee_amount',
    'grace_days',
    'late_fee_cap',
    'published_at',
    'created_by',
])]
class FeePlan extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const LATE_FEE_NONE = 'none';

    public const LATE_FEE_FIXED = 'fixed';

    public const LATE_FEE_PER_DAY = 'per_day';

    protected function casts(): array
    {
        return [
            'late_fee_amount' => 'decimal:2',
            'grace_days' => 'integer',
            'late_fee_cap' => 'decimal:2',
            'published_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeePlanItem::class);
    }

    public function instalments(): HasMany
    {
        return $this->hasMany(FeeInstalment::class);
    }

    public function studentFeeAccounts(): HasMany
    {
        return $this->hasMany(StudentFeeAccount::class);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }
}
