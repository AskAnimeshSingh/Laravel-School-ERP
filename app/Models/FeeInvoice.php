<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_fee_account_id',
    'academic_session_id',
    'student_id',
    'fee_instalment_id',
    'invoice_no',
    'due_on',
    'status',
    'original_amount',
    'waived_amount',
    'paid_amount',
    'late_fee_amount',
    'outstanding_amount',
    'notes',
])]
class FeeInvoice extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'original_amount' => 'decimal:2',
            'waived_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'late_fee_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(StudentFeeAccount::class, 'student_fee_account_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function feeInstalment(): BelongsTo
    {
        return $this->belongsTo(FeeInstalment::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(FeeAdjustment::class);
    }

    /** Re-derives what is still owed and the status from the amounts on the invoice, then saves. */
    public function recalculate(): void
    {
        $this->outstanding_amount = round(
            (float) $this->original_amount + (float) $this->late_fee_amount - (float) $this->waived_amount - (float) $this->paid_amount,
            2,
        );

        if ($this->status !== self::STATUS_CANCELLED) {
            $this->status = match (true) {
                (float) $this->outstanding_amount <= 0.009 => self::STATUS_PAID,
                (float) $this->paid_amount > 0 || (float) $this->waived_amount > 0 => self::STATUS_PARTIAL,
                default => self::STATUS_OPEN,
            };
        }

        $this->save();
    }

    public function outstanding(): float
    {
        return (float) $this->outstanding_amount;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}
