<?php

namespace App\Http\Controllers\Website\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsitePage;
use App\Models\WebsiteSection;
use App\Services\AuditLogger;
use App\Services\Website\WebsiteMedia;
use App\Services\Website\WebsiteOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function __construct(private WebsiteMedia $media, private AuditLogger $auditLogger) {}

    public function store(Request $request, WebsitePage $page): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(WebsiteSection::TYPES))]]);

        $section = $page->sections()->create([
            'type' => $data['type'],
            'sort_order' => (int) $page->sections()->max('sort_order') + 10,
            'is_active' => false,
        ]);

        return redirect()->route('admin.website.sections.edit', $section)->with('success', 'Fill in your new section and press Save.');
    }

    public function edit(WebsiteSection $section): View
    {
        return view('website.admin.sections.form', ['section' => $section->load('page')]);
    }

    public function update(Request $request, WebsiteSection $section): RedirectResponse
    {
        $data = $request->validate([
            'heading' => ['nullable', 'string', 'max:180'],
            'subheading' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:50000'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'button_label' => ['nullable', 'string', 'max:60'],
            'button_url' => ['nullable', 'string', 'max:500', 'not_regex:/^\s*(javascript|data|vbscript):/i'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'image_path' => WebsiteMedia::IMAGE_RULES,
            'video_path' => ['nullable', 'file', 'mimetypes:video/mp4', 'max:51200'],
            'items' => ['nullable', 'array', 'max:30'],
            'items.*.title' => ['nullable', 'string', 'max:300'],
            'items.*.text' => ['nullable', 'string', 'max:2000'],
            'items.*.image' => WebsiteMedia::IMAGE_RULES,
            'items.*.link_label' => ['nullable', 'string', 'max:60'],
            'items.*.link_url' => ['nullable', 'string', 'max:500', 'not_regex:/^\s*(javascript|data|vbscript):/i'],
        ]);

        $data['image_path'] = $this->media->replace($request, 'image_path', $section->image_path, 'pages');
        $data['video_path'] = $this->media->replace($request, 'video_path', $section->video_path, 'videos');
        $data['items'] = $this->items($request, $section);
        $data['is_active'] = $request->boolean('is_active');

        $section->update($data);
        $this->auditLogger->log('website', 'section.update', $section);

        return back()->with('success', 'Section saved.');
    }

    public function move(Request $request, WebsiteSection $section): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        WebsiteOrder::move($section->page->sections()->get(), $section->id, $data['direction']);

        return back();
    }

    public function toggle(WebsiteSection $section): RedirectResponse
    {
        $section->update(['is_active' => ! $section->is_active]);
        $this->auditLogger->log('website', 'section.toggle', $section);

        return back();
    }

    public function destroy(WebsiteSection $section): RedirectResponse
    {
        self::deleteFiles($section, $this->media);
        $pageId = $section->website_page_id;
        $this->auditLogger->log('website', 'section.delete', $section);
        $section->delete();

        return redirect()->route('admin.website.pages.edit', $pageId)->with('success', 'Section deleted.');
    }

    public static function deleteFiles(WebsiteSection $section, WebsiteMedia $media): void
    {
        $media->delete($section->image_path);
        $media->delete($section->video_path);

        foreach ($section->items ?? [] as $item) {
            $media->delete($item['image'] ?? null);
        }
    }

    /**
     * Rebuild the repeating entries. Image paths come only from the saved
     * record, never from the request.
     *
     * @return list<array{title: ?string, text: ?string, image: ?string, link_label?: ?string, link_url?: ?string}>
     */
    private function items(Request $request, WebsiteSection $section): array
    {
        $saved = $section->items ?? [];
        $items = [];
        $kept = [];

        foreach ($request->input('items', []) as $index => $row) {
            $current = $saved[$index]['image'] ?? null;
            $image = $current;

            if ($request->hasFile("items.{$index}.image")) {
                $image = $this->media->store($request->file("items.{$index}.image"), 'pages');
            } elseif (! empty($row['remove_image'])) {
                $image = null;
            }

            if (! empty($row['delete']) || (blank($row['title'] ?? null) && blank($row['text'] ?? null) && ! $image)) {
                continue;
            }

            $item = ['title' => $row['title'] ?? null, 'text' => $row['text'] ?? null, 'image' => $image];

            if ($section->type === 'slider') {
                $item['link_label'] = $row['link_label'] ?? null;
                $item['link_url'] = $row['link_url'] ?? null;
            }

            $items[] = $item;
            $kept[] = $image;
        }

        foreach ($saved as $item) {
            if (! empty($item['image']) && ! in_array($item['image'], $kept, true)) {
                $this->media->delete($item['image']);
            }
        }

        return $items;
    }
}
