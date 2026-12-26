<?php

namespace App\Models;

use Database\Factories\WebsitePageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'slug', 'template', 'title', 'nav_label', 'hero_title', 'hero_subtitle', 'hero_image', 'body', 'meta_title', 'meta_description', 'og_image', 'show_in_header', 'show_in_footer', 'is_published', 'sort_order'])]
class WebsitePage extends Model
{
    /** @use HasFactory<WebsitePageFactory> */
    use HasFactory;

    public const TEMPLATES = [
        'standard' => 'Standard page',
        'home' => 'Home page',
        'news' => 'News and notices list',
        'events' => 'Events list',
        'achievements' => 'Achievements list',
        'gallery' => 'Gallery',
        'contact' => 'Contact form',
    ];

    protected function casts(): array
    {
        return [
            'show_in_header' => 'boolean',
            'show_in_footer' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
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

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function url(): string
    {
        return $this->slug === 'home' ? url('/') : url($this->slug);
    }

    public function navLabel(): string
    {
        return $this->nav_label ?: $this->title;
    }
}
