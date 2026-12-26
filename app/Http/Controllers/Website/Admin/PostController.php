<?php

namespace App\Http\Controllers\Website\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsitePost;
use App\Services\AuditLogger;
use App\Services\Website\WebsiteMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private WebsiteMedia $media, private AuditLogger $auditLogger) {}

    public function index(): View
    {
        return view('website.admin.posts.index', [
            'posts' => WebsitePost::query()->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('website.admin.posts.form', ['post' => new WebsitePost(['type' => 'news', 'is_published' => true, 'published_at' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, new WebsitePost);
        $data['slug'] = $this->slug($data['title']);
        $post = WebsitePost::query()->create($data);
        $this->auditLogger->log('website', 'post.create', $post);

        return redirect()->route('admin.website.posts.edit', $post)->with('success', 'Post saved.');
    }

    public function edit(WebsitePost $post): View
    {
        return view('website.admin.posts.form', ['post' => $post]);
    }

    public function update(Request $request, WebsitePost $post): RedirectResponse
    {
        $post->update($this->validated($request, $post));
        $this->auditLogger->log('website', 'post.update', $post);

        return back()->with('success', 'Post saved.');
    }

    public function destroy(WebsitePost $post): RedirectResponse
    {
        $this->media->delete($post->image_path);
        $this->media->delete($post->attachment_path);
        $this->auditLogger->log('website', 'post.delete', $post);
        $post->delete();

        return redirect()->route('admin.website.posts.index')->with('success', 'Post deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, WebsitePost $post): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(WebsitePost::TYPES))],
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:50000'],
            'event_date' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'image_path' => WebsiteMedia::IMAGE_RULES,
            'attachment_path' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $data['image_path'] = $this->media->replace($request, 'image_path', $post->image_path, 'posts');
        $data['attachment_path'] = $this->media->replace($request, 'attachment_path', $post->attachment_path, 'posts');
        $data['published_at'] ??= now();
        $data['is_published'] = $request->boolean('is_published');
        $data['is_pinned'] = $request->boolean('is_pinned');

        return $data;
    }

    private function slug(string $title): string
    {
        $base = Str::slug($title) ?: 'update';
        $slug = $base;

        for ($i = 2; WebsitePost::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
