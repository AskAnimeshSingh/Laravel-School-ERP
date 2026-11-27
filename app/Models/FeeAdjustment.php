<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_fee_account_id',
    'student_id',
    'academic_session_id',
    'type',
    'amount',
    'status',
    'effective_from',
    'effective_to',
    'approval_request_id',
    'fee_invoice_id',
    'reason',
    'created_by',
])]
class FeeAdjustment extends Model
{
    public const TYPE_WAIVER = 'waiver';

    public const TYPE_SCHOLARSHIP = 'scholarship';

    public const TYPE_SIBLING = 'sibling';

    public const TYPE_STAFF = 'staff';

    public const TYPE_RTE = 'rte';

    public const TYPE_CONCESSION = 'concession';

    public const TYPE_LATE_FEE = 'late_fee';

    public const TYPE_OPENING = 'opening';

    public const TYPE_REVERSE = 'reverse';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function studentFeeAccount(): BelongsTo
    {
        return $this->belongsTo(StudentFeeAccount::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    public function feeInvoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
