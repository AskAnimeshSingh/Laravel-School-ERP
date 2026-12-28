<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title',
    'title_hi',
    'body',
    'body_hi',
    'audience',
    'status',
    'published_at',
    'expires_at',
    'created_by',
])]
class Notice extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** Published and not past its expiry. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeForAudience(Builder $query, ?User $viewer): Builder
    {
        $audience = match (true) {
            $viewer?->hasRole('parent') ?? false => 'parents',
            $viewer?->hasRole('student') ?? false => 'students',
            default => 'staff',
        };

        return $query->whereIn('audience', ['all', $audience]);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
