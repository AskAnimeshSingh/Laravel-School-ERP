<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'student_fee_account_id',
    'student_id',
    'academic_session_id',
    'mode',
    'amount',
    'reference_no',
    'cheque_no',
    'cheque_status',
    'paid_on',
    'status',
    'recorded_by',
    'notes',
    'reversed_at',
    'reversed_by',
    'reverse_reason',
])]
class FeePayment extends Model
{
    public const STATUS_POSTED = 'posted';

    public const STATUS_REVERSED = 'reversed';

    public const MODE_CASH = 'cash';

    public const MODE_UPI = 'upi';

    public const MODE_BANK = 'bank';

    public const MODE_CHEQUE = 'cheque';

    public const CHEQUE_PENDING = 'pending';

    public const CHEQUE_CLEARED = 'cleared';

    public const CHEQUE_BOUNCED = 'bounced';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'reversed_at' => 'datetime',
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(FeeReceipt::class);
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isReversed(): bool
    {
        return $this->status === self::STATUS_REVERSED;
    }
}
