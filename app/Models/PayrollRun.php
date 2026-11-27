<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'year',
    'month',
    'status',
    'total_gross',
    'total_net',
    'staff_count',
    'run_by',
    'processed_at',
])]
class PayrollRun extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PROCESSED = 'processed';

    protected function casts(): array
    {
        return [
            'total_gross' => 'decimal:2',
            'total_net' => 'decimal:2',
            'staff_count' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function periodLabel(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }
}
