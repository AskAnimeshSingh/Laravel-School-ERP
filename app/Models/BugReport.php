<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title',
    'steps',
    'severity',
    'status',
    'screenshot_path',
    'reported_by',
    'assigned_to',
])]
class BugReport extends Model
{
    public const STATUS_OPEN = 'open';

    protected function casts(): array
    {
        return [];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
