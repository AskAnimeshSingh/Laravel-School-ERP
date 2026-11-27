<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fee_payment_id',
    'receipt_no',
    'issued_at',
    'issued_by',
    'pdf_path',
    'is_reversed',
])]
class FeeReceipt extends Model
{
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'is_reversed' => 'boolean',
        ];
    }

    public function feePayment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
