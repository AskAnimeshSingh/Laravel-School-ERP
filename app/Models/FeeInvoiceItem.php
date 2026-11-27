<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fee_invoice_id',
    'fee_head_id',
    'description',
    'original_amount',
    'waived_amount',
    'payable_amount',
])]
class FeeInvoiceItem extends Model
{
    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'waived_amount' => 'decimal:2',
            'payable_amount' => 'decimal:2',
        ];
    }

    public function feeInvoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class);
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }
}
