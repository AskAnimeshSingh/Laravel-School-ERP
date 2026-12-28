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

    public function isVisibleTo(User $user): bool
    {
        if ($this->permission_key && ! $user->hasPermission($this->permission_key)) {
            return false;
        }

        $roles = $this->default_roles ?? [];

        if ($roles === [] || $user->isManagement()) {
            return true;
        }

        return $user->role && in_array($user->role->code, $roles, true);
    }
}
