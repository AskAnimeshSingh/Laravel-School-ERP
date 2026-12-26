<?php

namespace App\Http\Controllers\Website;

use App\Models\WebsitePage;
use App\Models\WebsitePost;
use App\Services\Website\WebsiteSettings;
use Illuminate\Http\Response;

class SeoController extends SiteController
{
    public function sitemap(): Response
    {
        return response()
            ->view('website.seo.sitemap', [
                'pages' => WebsitePage::query()->published()->orderBy('sort_order')->get(),
                'posts' => WebsitePost::query()->published()->newestFirst()->get(),
            ])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Allow: /', 'Disallow: /admin', 'Disallow: /login', 'Disallow: /dashboard', '', 'Sitemap: '.url('sitemap.xml')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * Plain-text summary of the school for answer engines and AI assistants.
     */
    public function llms(WebsiteSettings $settings): Response
    {
        $site = $settings->all();
        $lines = ['# '.$site['school_name'], '', '> '.$site['footer_about'], ''];

        foreach (['address' => 'Address', 'phone' => 'Phone', 'email' => 'Email', 'office_hours' => 'Office hours'] as $key => $label) {
            if (filled($site[$key])) {
                $lines[] = "- {$label}: {$site[$key]}";
            }
        }

        $lines = [...$lines, '', '## Pages', ''];

        foreach (WebsitePage::query()->published()->orderBy('sort_order')->get() as $page) {
            $lines[] = "- [{$page->title}]({$page->url()})".($page->meta_description ? ": {$page->meta_description}" : '');
        }

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
