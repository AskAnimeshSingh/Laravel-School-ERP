<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'name', 'name_hi', 'permission_key', 'default_roles', 'sort_order', 'is_active'])]
class DashboardWidget extends Model
{
    protected function casts(): array
    {
        return [
            'default_roles' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
