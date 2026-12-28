<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;

#[Fillable(['role_id', 'name', 'email', 'phone', 'locale', 'avatar_path', 'is_active', 'password', 'last_login_at', 'must_change_password', 'locked_at', 'failed_logins'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function permissionOverrides(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission')
            ->withPivot('allowed');
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function hasRole(string ...$codes): bool
    {
        if (! $this->role) {
            return false;
        }

        return in_array($this->role->code, $codes, true);
    }

    public function isManagement(): bool
    {
        return $this->hasRole('management_1', 'management_2');
    }

    /**
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        $cacheKey = "user:{$this->id}:permissions:v1";

        return Cache::remember($cacheKey, now()->addHour(), function (): array {
            $this->loadMissing(['role.permissions', 'permissionOverrides']);

            $keys = $this->role?->permissions->pluck('key')->all() ?? [];

            foreach ($this->permissionOverrides as $permission) {
                if ($permission->pivot->allowed) {
                    $keys[] = $permission->key;
                } else {
                    $keys = array_values(array_filter($keys, fn (string $key): bool => $key !== $permission->key));
                }
            }

            return array_values(array_unique($keys));
        });
    }

    public function clearPermissionCache(): void
    {
        Cache::forget("user:{$this->id}:permissions:v1");
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isManagement()) {
            return true;
        }

        return in_array($permission, $this->permissionKeys(), true);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        if ($this->isManagement()) {
            return true;
        }

        $owned = $this->permissionKeys();

        foreach ($permissions as $permission) {
            if (in_array($permission, $owned, true)) {
                return true;
            }
        }

        return false;
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return asset($this->avatar_path);
    }
}
