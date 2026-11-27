<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'staff_id',
    'year',
    'leave_type',
    'allocated',
    'used',
])]
class LeaveBalance extends Model
{
    public const TYPE_CASUAL = 'casual';

    public const TYPE_SICK = 'sick';

    protected function casts(): array
    {
        return [
            'allocated' => 'decimal:2',
            'used' => 'decimal:2',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function remaining(): float
    {
        return max(0, (float) $this->allocated - (float) $this->used);
    }
}
