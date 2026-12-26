<?php

namespace App\Http\Controllers\Website;

use App\Models\WebsiteGalleryItem;
use App\Models\WebsitePage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PageController extends SiteController
{
    public function home(): View
    {
        return $this->page('home');
    }

    public function show(string $slug): View|RedirectResponse
    {
        if ($slug === 'home') {
            return redirect('/', 301);
        }

        return $this->page($slug);
    }

    private function page(string $slug): View
    {
        $page = WebsitePage::query()->published()->where('slug', $slug)
            ->with(['sections' => fn ($query) => $query->where('is_active', true), 'parent'])
            ->firstOrFail();

        $types = $page->sections->pluck('type');

        return $this->render('website.page', [
            'page' => $page,
            'subPages' => WebsitePage::query()->published()->where('parent_id', $page->id)->orderBy('sort_order')->get(),
            'listing' => match ($page->template) {
                'news' => $this->posts(['news', 'notice'])->paginate(9),
                'events' => $this->posts(['event'])->paginate(9),
                'achievements' => $this->posts(['achievement'])->paginate(9),
                default => null,
            },
            'latestNews' => $types->contains('latest_news') ? $this->posts(['news', 'notice'])->take(3)->get() : collect(),
            'events' => $types->contains('upcoming_events') ? $this->posts(['event'])->take(3)->get() : collect(),
            'galleryPreview' => $types->contains('gallery_preview') ? $this->gallery()->take(8)->get() : collect(),
            'albums' => $page->template === 'gallery' ? $this->gallery()->get()->groupBy('album') : collect(),
        ]);
    }

    private function gallery()
    {
        return WebsiteGalleryItem::query()->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }
}
