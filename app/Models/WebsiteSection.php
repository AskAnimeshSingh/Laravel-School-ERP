<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['website_page_id', 'type', 'heading', 'subheading', 'body', 'image_path', 'video_url', 'video_path', 'button_label', 'button_url', 'items', 'sort_order', 'is_active'])]
class WebsiteSection extends Model
{
    public const TYPES = [
        'slider' => 'Hero slider (replaces the top banner)',
        'text' => 'Text',
        'image_text' => 'Image with text',
        'cards' => 'Cards',
        'stats' => 'Highlights / numbers',
        'faq' => 'Questions and answers (FAQ)',
        'video' => 'Video',
        'cta' => 'Call to action banner',
        'latest_news' => 'Latest news and notices (automatic)',
        'upcoming_events' => 'Events (automatic)',
        'gallery_preview' => 'Gallery preview (automatic)',
    ];

    /**
     * The editor inputs each type actually uses on the website.
     */
    public const FIELDS = [
        'slider' => ['items'],
        'text' => ['subheading', 'body', 'image', 'button'],
        'image_text' => ['subheading', 'body', 'image', 'button'],
        'cards' => ['subheading', 'body', 'items', 'button'],
        'stats' => ['subheading', 'items', 'button'],
        'faq' => ['subheading', 'body', 'items'],
        'video' => ['subheading', 'body', 'video', 'image', 'button'],
        'cta' => ['subheading', 'body', 'button'],
        'latest_news' => ['subheading', 'body', 'button'],
        'upcoming_events' => ['subheading', 'body', 'button'],
        'gallery_preview' => ['subheading', 'body', 'button'],
    ];

    public const DESCRIPTIONS = [
        'slider' => 'Large moving banner at the top',
        'text' => 'Heading and paragraphs',
        'image_text' => 'Photo beside text',
        'cards' => 'Boxes with title, text and photo',
        'stats' => 'Big numbers or short facts',
        'faq' => 'Questions that open to show answers',
        'video' => 'YouTube, Vimeo or MP4',
        'cta' => 'Coloured strip with a button',
        'latest_news' => 'Newest posts appear by themselves',
        'upcoming_events' => 'Events appear by themselves',
        'gallery_preview' => 'Gallery photos appear by themselves',
    ];

    public function has(string $field): bool
    {
        return in_array($field, self::FIELDS[$this->type] ?? [], true);
    }

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(WebsitePage::class, 'website_page_id');
    }
}
