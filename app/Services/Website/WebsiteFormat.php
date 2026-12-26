<?php

namespace App\Services\Website;

use Illuminate\Support\Str;

class WebsiteFormat
{
    /**
     * Render admin-written Markdown. Raw HTML and unsafe links are removed.
     */
    public static function markdown(?string $text): string
    {
        return $text ? Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]) : '';
    }

    /**
     * Turn a CMS link ("contact", "/contact" or a full URL) into an href.
     */
    public static function link(?string $target): string
    {
        $target = trim((string) $target);

        if (preg_match('/^(https?:|mailto:|tel:|#)/i', $target)) {
            return $target;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $target)) {
            return '#';
        }

        return url(ltrim($target, '/'));
    }

    public static function embedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $url, $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $match)) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }

        return null;
    }
}
