<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'name_hi', 'starts_on', 'ends_on', 'is_current', 'status', 'closed_at', 'closed_by'])]
class AcademicSession extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
            'closed_at' => 'datetime',
        ];
    }

    public static function isClosed(int $id): bool
    {
        return static::query()->whereKey($id)->whereNotNull('closed_at')->exists();
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }
}
