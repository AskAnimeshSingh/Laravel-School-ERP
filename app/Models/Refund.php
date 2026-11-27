<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fee_payment_id',
    'student_id',
    'academic_session_id',
    'type',
    'amount',
    'status',
    'approval_request_id',
    'execution_reference',
    'refund_receipt_no',
    'reason',
    'requested_by',
    'executed_by',
    'executed_at',
])]
class Refund extends Model
{
    public const TYPE_EXCESS = 'excess';

    public const TYPE_DUPLICATE = 'duplicate';

    public const TYPE_ADMISSION_CANCEL = 'admission_cancel';

    public const TYPE_WITHDRAWAL = 'withdrawal';

    public const TYPE_OTHER = 'other';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PENDING_EXECUTION = 'pending_execution';

    public const STATUS_EXECUTED = 'executed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'executed_at' => 'datetime',
        ];
    }

    public function feePayment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class);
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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, [
            self::STATUS_EXECUTED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ], true);
    }
}
