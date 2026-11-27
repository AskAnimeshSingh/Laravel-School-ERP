<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key',
    'module',
    'name',
    'name_hi',
    'permission_key',
    'category',
    'supports_export',
    'is_active',
    'sort_order',
])]
class ReportDefinition extends Model
{
    protected function casts(): array
    {
        return [
            'supports_export' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
