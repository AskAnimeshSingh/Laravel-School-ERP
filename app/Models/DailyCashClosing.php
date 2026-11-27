<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'closing_date',
    'cash_total',
    'upi_total',
    'bank_total',
    'cheque_total',
    'grand_total',
    'receipt_count',
    'closed_by',
    'notes',
])]
class DailyCashClosing extends Model
{
    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'cash_total' => 'decimal:2',
            'upi_total' => 'decimal:2',
            'bank_total' => 'decimal:2',
            'cheque_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'receipt_count' => 'integer',
        ];
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
