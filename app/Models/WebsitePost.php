<?php

namespace App\Models;

use Database\Factories\WebsitePostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'title', 'slug', 'excerpt', 'body', 'image_path', 'attachment_path', 'event_date', 'published_at', 'is_published', 'is_pinned'])]
class WebsitePost extends Model
{
    /** @use HasFactory<WebsitePostFactory> */
    use HasFactory;

    public const TYPES = [
        'news' => 'News',
        'notice' => 'Notice',
        'event' => 'Event / celebration',
        'achievement' => 'Achievement',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'published_at' => 'datetime',
            'is_published' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id');
    }
}
