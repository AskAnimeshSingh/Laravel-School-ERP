<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name_en',
    'name_hi',
    'is_active',
    'is_optional',
    'is_one_time',
    'sort_order',
])]
class FeeHead extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_optional' => 'boolean',
            'is_one_time' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(FeePlanItem::class);
    }

    public function instalmentItems(): HasMany
    {
        return $this->hasMany(FeeInstalmentItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }
}
