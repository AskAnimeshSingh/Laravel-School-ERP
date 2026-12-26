<?php

namespace App\Http\Controllers\Website\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsitePage;
use App\Services\AuditLogger;
use App\Services\Website\WebsiteMedia;
use App\Services\Website\WebsiteOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private WebsiteMedia $media, private AuditLogger $auditLogger) {}

    public function index(): View
    {
        $pages = WebsitePage::query()->withCount('sections')->orderBy('sort_order')->orderBy('id')->get();

        return view('website.admin.pages.index', [
            'pages' => $pages->whereNull('parent_id')->values(),
            'children' => $pages->whereNotNull('parent_id')->groupBy('parent_id'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new WebsitePage(['template' => 'standard', 'is_published' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $page = WebsitePage::query()->create($this->validated($request, new WebsitePage));
        $this->auditLogger->log('website', 'page.create', $page);

        return redirect()->route('admin.website.pages.edit', $page)->with('success', 'Page created. Add sections below.');
    }

    public function edit(WebsitePage $page): View
    {
        return $this->form($page->load('sections'));
    }

    public function update(Request $request, WebsitePage $page): RedirectResponse
    {
        $page->update($this->validated($request, $page));
        $this->auditLogger->log('website', 'page.update', $page);

        return back()->with('success', 'Page saved.');
    }

    public function destroy(WebsitePage $page): RedirectResponse
    {
        if ($page->slug === 'home') {
            return back()->with('warning', 'The home page cannot be deleted.');
        }

        $page->load('sections');

        foreach ($page->sections as $section) {
            SectionController::deleteFiles($section, $this->media);
        }

        $this->media->delete($page->hero_image);
        $this->media->delete($page->og_image);
        $this->auditLogger->log('website', 'page.delete', $page);
        $page->delete();

        return redirect()->route('admin.website.index')->with('success', 'Page deleted.');
    }

    public function move(Request $request, WebsitePage $page): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        $siblings = WebsitePage::query()->where('parent_id', $page->parent_id)->orderBy('sort_order')->orderBy('id')->get();

        WebsiteOrder::move($siblings, $page->id, $data['direction']);

        return back();
    }

    private function form(WebsitePage $page): View
    {
        return view('website.admin.pages.form', [
            'page' => $page,
            'parents' => WebsitePage::query()->whereNull('parent_id')->where('slug', '!=', 'home')
                ->when($page->exists, fn ($query) => $query->whereKeyNot($page->id))
                ->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, WebsitePage $page): array
    {
        $isHome = $page->slug === 'home';

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => $isHome ? ['exclude'] : [
                'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::notIn($this->reservedSlugs()),
                Rule::unique('website_pages', 'slug')->ignore($page->id),
            ],
            'template' => $isHome ? ['exclude'] : ['required', Rule::in(array_keys(WebsitePage::TEMPLATES))],
            'parent_id' => ['nullable', 'integer', Rule::exists('website_pages', 'id')->whereNull('parent_id'), Rule::notIn([$page->id])],
            'nav_label' => ['nullable', 'string', 'max:60'],
            'hero_title' => ['nullable', 'string', 'max:180'],
            'hero_subtitle' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:50000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'hero_image' => WebsiteMedia::IMAGE_RULES,
            'og_image' => WebsiteMedia::IMAGE_RULES,
        ]);

        $data['hero_image'] = $this->media->replace($request, 'hero_image', $page->hero_image, 'pages');
        $data['og_image'] = $this->media->replace($request, 'og_image', $page->og_image, 'seo');
        if (! $page->exists) {
            $data['sort_order'] = (int) WebsitePage::query()->max('sort_order') + 10;
        }

        $data['show_in_header'] = $request->boolean('show_in_header');
        $data['show_in_footer'] = $request->boolean('show_in_footer');
        $data['is_published'] = $isHome || $request->boolean('is_published');

        return $data;
    }

    /**
     * First path segments already used by the ERP or the project folders.
     *
     * @return list<string>
     */
    private function reservedSlugs(): array
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($route): bool => str_starts_with((string) $route->getName(), 'website.'))
            ->map(fn ($route): string => explode('/', $route->uri())[0])
            ->filter();

        $folders = collect(glob(base_path('*'), GLOB_ONLYDIR))->map(fn (string $path): string => basename($path));

        return $routes->merge($folders)->push('home', 'updates', 'uploads', 'build', 'icons')->unique()->values()->all();
    }
}
