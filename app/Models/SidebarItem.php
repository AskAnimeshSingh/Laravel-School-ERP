<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'key',
    'parent_id',
    'route_name',
    'url',
    'icon',
    'label_en',
    'label_hi',
    'permission_key',
    'sort_order',
    'is_active',
    'is_phase_gated',
])]
class SidebarItem extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_phase_gated' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === 'hi' && filled($this->label_hi)) {
            return $this->label_hi;
        }

        return $this->label_en;
    }
}
