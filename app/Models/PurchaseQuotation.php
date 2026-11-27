<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_request_id',
    'vendor_id',
    'vendor_name',
    'amount',
    'quote_path',
    'is_selected',
])]
class PurchaseQuotation extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_selected' => 'boolean',
        ];
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
