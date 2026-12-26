@extends('layouts.app')
@section('title', $post->exists ? 'Edit post' : 'New post')
@section('content')
    @include('website.admin.partials.nav', ['heading' => $post->exists ? 'Edit post' : 'New post'])
    <form method="POST" action="{{ $post->exists ? route('admin.website.posts.update', $post) : route('admin.website.posts.store') }}" enctype="multipart/form-data" class="erp-card space-y-4 p-5">
        @csrf
        @if ($post->exists) @method('PUT') @endif
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium" for="f-type">Type</label>
                <select id="f-type" name="type" class="erp-input">
                    @foreach (\App\Models\WebsitePost::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $post->type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @include('website.admin.partials.field', ['name' => 'title', 'label' => 'Title', 'value' => $post->title, 'type' => 'text', 'required' => true, 'class' => ''])
            @include('website.admin.partials.field', ['name' => 'event_date', 'label' => 'Event date (optional)', 'value' => $post->event_date?->format('Y-m-d'), 'type' => 'date', 'required' => false, 'class' => ''])
            @include('website.admin.partials.field', ['name' => 'published_at', 'label' => 'Publish from', 'value' => $post->published_at?->format('Y-m-d\TH:i'), 'type' => 'datetime-local', 'required' => false, 'class' => ''])
        </div>
        @include('website.admin.partials.field', ['name' => 'excerpt', 'label' => 'Short summary', 'value' => $post->excerpt, 'type' => 'textarea', 'rows' => 2, 'class' => ''])
        @include('website.admin.partials.field', ['name' => 'body', 'label' => 'Full text', 'value' => $post->body, 'type' => 'textarea', 'rows' => 10, 'class' => '', 'hint' => 'Markdown: **bold**, - list item, [link](https://…)'])
        @include('website.admin.partials.image', ['name' => 'image_path', 'label' => 'Photo', 'path' => $post->image_path])
        <div>
            <label class="mb-1 block text-sm font-medium" for="f-pdf">Notice PDF (optional)</label>
            <input id="f-pdf" type="file" name="attachment_path" accept="application/pdf" class="erp-input">
            @if ($post->attachment_path)
                <p class="mt-2 text-sm"><a href="{{ asset($post->attachment_path) }}" target="_blank" class="text-sky-700 underline">Current PDF</a>
                    <label class="ml-3 text-rose-700"><input type="checkbox" name="remove_attachment_path" value="1"> Remove</label></p>
            @endif
        </div>
        <div class="flex flex-wrap gap-5 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published))> Published</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $post->is_pinned))> Keep at top</label>
        </div>
        <button class="erp-btn-primary">Save post</button>
    </form>
    @if ($post->exists)
        <form method="POST" action="{{ route('admin.website.posts.destroy', $post) }}" class="mt-4" onsubmit="return confirm('Delete this post?')">
            @csrf @method('DELETE')
            <button class="erp-btn-danger">Delete post</button>
        </form>
    @endif
@endsection
