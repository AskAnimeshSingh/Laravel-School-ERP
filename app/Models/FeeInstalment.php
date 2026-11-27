<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'fee_plan_id',
    'name',
    'due_on',
    'sequence',
])]
class FeeInstalment extends Model
{
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'sequence' => 'integer',
        ];
    }

    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeInstalmentItem::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class);
    }
}
