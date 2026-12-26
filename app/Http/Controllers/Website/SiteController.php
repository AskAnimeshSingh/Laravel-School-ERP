<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\WebsitePage;
use App\Models\WebsitePost;
use App\Services\Website\WebsiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

abstract class SiteController extends Controller
{
    public function __construct(protected WebsiteSettings $settings) {}

    /**
     * Render a public view with the shared header and footer data.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $view, array $data = []): View
    {
        $pages = WebsitePage::query()->published()->orderBy('sort_order')->get();

        return view($view, [
            'site' => $this->settings->all(),
            'headerPages' => $this->tree($pages->where('show_in_header', true)),
            'footerPages' => $pages->where('show_in_footer', true),
            ...$data,
        ]);
    }

    /**
     * @param  list<string>  $types
     */
    protected function posts(array $types)
    {
        return WebsitePost::query()->published()->whereIn('type', $types)->newestFirst();
    }

    /**
     * Group menu pages under their parents without extra queries.
     *
     * @param  Collection<int, WebsitePage>  $pages
     */
    private function tree(Collection $pages): Collection
    {
        $ids = $pages->pluck('id');

        return $pages
            ->filter(fn (WebsitePage $page): bool => ! $page->parent_id || ! $ids->contains($page->parent_id))
            ->each(fn (WebsitePage $page) => $page->setRelation('children', $pages->where('parent_id', $page->id)->values()))
            ->values();
    }
}
