<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'type',
    'subject_type',
    'subject_id',
    'title',
    'status',
    'amount',
    'requires_dual_approval',
    'dual_approvals_count',
    'created_by',
    'current_step',
    'payload',
    'executed_at',
    'executed_by',
])]
class ApprovalRequest extends Model
{
    public const TYPE_FEE_STRUCTURE_PUBLISH = 'fee_structure_publish';

    public const TYPE_FEE_WAIVER = 'fee_waiver';

    public const TYPE_SCHOLARSHIP = 'scholarship';

    public const TYPE_REFUND = 'refund';

    public const TYPE_PAYMENT_REVERSAL = 'payment_reversal';

    public const TYPE_RESULT_CORRECTION = 'result_correction';

    public const TYPE_REIMBURSEMENT = 'reimbursement';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_EXPENSE = 'expense';

    public const TYPE_STAFF_APPOINTMENT = 'staff_appointment';

    public const TYPE_LEAVE = 'leave';

    public const TYPE_SALARY_REVISION = 'salary_revision';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_PENDING_VERIFY = 'pending_verify';

    public const STATUS_PENDING_RECOMMEND = 'pending_recommend';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_PENDING_SECOND_APPROVAL = 'pending_second_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_PENDING_EXECUTION = 'pending_execution';

    public const STATUS_EXECUTED = 'executed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RETURNED = 'returned';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'requires_dual_approval' => 'boolean',
            'dual_approvals_count' => 'integer',
            'payload' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class)->orderBy('id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(FeeAdjustment::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isExecuted(): bool
    {
        return $this->status === self::STATUS_EXECUTED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_EXECUTED,
            self::STATUS_CANCELLED,
        ], true);
    }

    public function dualApprovalSatisfied(): bool
    {
        if (! $this->requires_dual_approval) {
            return true;
        }

        return $this->dual_approvals_count >= 2;
    }

    public function reference(): string
    {
        return 'APR-'.$this->id;
    }
}
