<?php

namespace App\Http\Controllers\Website\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsiteGalleryItem;
use App\Services\Website\WebsiteMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(private WebsiteMedia $media) {}

    public function index(): View
    {
        return view('website.admin.gallery.index', [
            'items' => WebsiteGalleryItem::query()->orderBy('album')->orderBy('sort_order')->orderByDesc('id')->paginate(24),
        ]);
    }

    public function create(): View
    {
        return view('website.admin.gallery.form', ['item' => new WebsiteGalleryItem(['album' => 'School', 'is_active' => true, 'sort_order' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        WebsiteGalleryItem::query()->create($this->validated($request, new WebsiteGalleryItem));

        return redirect()->route('admin.website.gallery.index')->with('success', 'Added to gallery.');
    }

    public function edit(WebsiteGalleryItem $item): View
    {
        return view('website.admin.gallery.form', ['item' => $item]);
    }

    public function update(Request $request, WebsiteGalleryItem $item): RedirectResponse
    {
        $item->update($this->validated($request, $item));

        return redirect()->route('admin.website.gallery.index')->with('success', 'Gallery item saved.');
    }

    public function destroy(WebsiteGalleryItem $item): RedirectResponse
    {
        $this->media->delete($item->image_path);
        $item->delete();

        return back()->with('success', 'Removed from gallery.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, WebsiteGalleryItem $item): array
    {
        $needsMedia = ! $item->image_path && ! $request->filled('video_url');

        $data = $request->validate([
            'album' => ['required', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:180'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image_path' => [$needsMedia ? 'required' : 'nullable', ...array_slice(WebsiteMedia::IMAGE_RULES, 1)],
        ], ['image_path.required' => 'Upload a photo or enter a video link.']);

        $data['image_path'] = $this->media->replace($request, 'image_path', $item->image_path, 'gallery');
        $data['sort_order'] ??= 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
