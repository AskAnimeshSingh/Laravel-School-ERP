<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key',
    'name',
    'event_key',
    'severity',
    'threshold',
    'notify_roles',
    'channels',
    'is_active',
])]
class AlertRule extends Model
{
    protected function casts(): array
    {
        return [
            'threshold' => 'array',
            'notify_roles' => 'array',
            'channels' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
