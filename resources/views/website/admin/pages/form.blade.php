@extends('layouts.app')
@section('title', $page->exists ? 'Edit page' : 'New page')
@section('content')
    @include('website.admin.partials.nav', ['heading' => $page->exists ? $page->title : 'New page', 'view' => $page->exists ? $page->url() : null])
    @php
        $isHome = $page->slug === 'home';
        $hasSlider = $page->exists && $page->sections->contains(fn ($section) => $section->type === 'slider' && $section->is_active);
    @endphp

    @if ($page->exists)
        <h2 class="erp-card-title mb-1">Sections on this page</h2>
        <p class="mb-3 text-sm text-slate-500">They appear on the website in this order.</p>
        <ul class="space-y-2">
            @forelse ($page->sections as $section)
                <li class="erp-card flex flex-wrap items-center gap-3 p-3 {{ $section->is_active ? '' : 'opacity-60' }}">
                    @include('website.admin.partials.move', ['action' => route('admin.website.sections.move', $section), 'label' => $section->heading ?: 'section', 'first' => $loop->first, 'last' => $loop->last])
                    <a href="{{ route('admin.website.sections.edit', $section) }}" class="min-w-0 flex-1 basis-40">
                        <span class="block font-bold text-brand">{{ $section->heading ?: '(no heading)' }}</span>
                        <span class="block text-xs text-slate-500">{{ \App\Models\WebsiteSection::TYPES[$section->type] ?? $section->type }}{{ $section->is_active ? '' : ' · hidden' }}</span>
                    </a>
                    <span class="flex flex-wrap">
                        <form method="POST" action="{{ route('admin.website.sections.toggle', $section) }}">
                            @csrf
                            <button class="erp-btn-secondary erp-btn-sm">{{ $section->is_active ? 'Hide' : 'Show' }}</button>
                        </form>
                        <a href="{{ route('admin.website.sections.edit', $section) }}" class="erp-btn-primary erp-btn-sm">Edit</a>
                        <form method="POST" action="{{ route('admin.website.sections.destroy', $section) }}" onsubmit="return confirm('Delete this section?')">
                            @csrf @method('DELETE')
                            <button class="erp-btn-danger erp-btn-sm">Delete</button>
                        </form>
                    </span>
                </li>
            @empty
                <li class="erp-card p-4 text-sm text-slate-500">No sections yet. Add one below.</li>
            @endforelse
        </ul>

        <details class="cms-panel mt-3" @if ($page->sections->isEmpty()) open @endif>
            <summary>+ Add a section</summary>
            <form method="POST" action="{{ route('admin.website.sections.store', $page) }}" class="grid gap-2 p-4 pt-0 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                @foreach (\App\Models\WebsiteSection::TYPES as $value => $label)
                    @continue($value === 'slider' && $page->sections->contains('type', 'slider'))
                    <button name="type" value="{{ $value }}" class="cms-tile">
                        <span class="block font-bold text-brand">{{ $label }}</span>
                        <span class="block text-xs text-slate-500">{{ \App\Models\WebsiteSection::DESCRIPTIONS[$value] }}</span>
                    </button>
                @endforeach
            </form>
        </details>
        <h2 class="erp-card-title mb-3 mt-8">Page settings</h2>
    @endif

    <form method="POST" action="{{ $page->exists ? route('admin.website.pages.update', $page) : route('admin.website.pages.store') }}" enctype="multipart/form-data" class="space-y-3">
        @csrf
        @if ($page->exists) @method('PUT') @endif

        <details class="cms-panel" @if (! $page->exists || $errors->any()) open @endif>
            <summary>Name, address and menu</summary>
            <div class="space-y-4 p-4 pt-0">
                <div class="grid gap-4 md:grid-cols-2">
                    @include('website.admin.partials.field', ['name' => 'title', 'label' => 'Page title', 'value' => $page->title, 'type' => 'text', 'required' => true, 'class' => ''])
                    @include('website.admin.partials.field', ['name' => 'nav_label', 'label' => 'Short menu name (optional)', 'value' => $page->nav_label, 'type' => 'text', 'required' => false, 'class' => ''])
                    @unless ($isHome)
                        @include('website.admin.partials.field', ['name' => 'slug', 'label' => 'Page address (lowercase-with-dashes)', 'value' => $page->slug, 'type' => 'text', 'required' => true, 'class' => ''])
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="f-template">Page layout</label>
                            <select id="f-template" name="template" class="erp-input">
                                @foreach (\App\Models\WebsitePage::TEMPLATES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('template', $page->template) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="f-parent">Show under (menu dropdown)</label>
                            <select id="f-parent" name="parent_id" class="erp-input">
                                <option value="">— Top level —</option>
                                @foreach ($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected((int) old('parent_id', $page->parent_id) === $parent->id)>{{ $parent->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endunless
                </div>
                <div class="flex flex-wrap gap-5 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="show_in_header" value="1" @checked(old('show_in_header', $page->show_in_header))> Show in header menu</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))> Show in footer</label>
                    @unless ($isHome)
                        <label class="flex items-center gap-2"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Published</label>
                    @endunless
                </div>
            </div>
        </details>

        <details class="cms-panel">
            <summary>Top banner and main text</summary>
            <div class="space-y-4 p-4 pt-0">
                @if ($hasSlider)
                    <p class="rounded-xl bg-gold-soft px-3 py-2 text-sm">This page shows a Hero slider, so the banner fields are not visible. Edit the slider in the sections list.</p>
                @endif
                @include('website.admin.partials.field', ['name' => 'hero_title', 'label' => 'Banner heading (defaults to page title)', 'value' => $page->hero_title, 'type' => 'text', 'required' => false, 'class' => ''])
                @include('website.admin.partials.field', ['name' => 'hero_subtitle', 'label' => 'Banner text', 'value' => $page->hero_subtitle, 'type' => 'textarea', 'rows' => 2, 'class' => ''])
                @include('website.admin.partials.image', ['name' => 'hero_image', 'label' => 'Banner background photo', 'path' => $page->hero_image])
                @include('website.admin.partials.field', ['name' => 'body', 'label' => 'Main text (above the sections)', 'value' => $page->body, 'type' => 'textarea', 'rows' => 10, 'class' => '', 'hint' => 'Markdown: ## Heading, **bold**, - list item, [link](https://…)'])
            </div>
        </details>

        <details class="cms-panel">
            <summary>Google and social sharing (SEO)</summary>
            <div class="space-y-4 p-4 pt-0">
                @include('website.admin.partials.field', ['name' => 'meta_title', 'label' => 'SEO title', 'value' => $page->meta_title, 'type' => 'text', 'required' => false, 'class' => ''])
                @include('website.admin.partials.field', ['name' => 'meta_description', 'label' => 'SEO description (about 150 characters)', 'value' => $page->meta_description, 'type' => 'textarea', 'rows' => 2, 'class' => ''])
                @include('website.admin.partials.image', ['name' => 'og_image', 'label' => 'Social share image', 'path' => $page->og_image])
            </div>
        </details>

        <button class="erp-btn-primary">{{ $page->exists ? 'Save page settings' : 'Create page' }}</button>
    </form>

    @if ($page->exists && ! $isHome)
        <form method="POST" action="{{ route('admin.website.pages.destroy', $page) }}" class="mt-6" onsubmit="return confirm('Delete this page and all its sections?')">
            @csrf @method('DELETE')
            <button class="erp-btn-danger">Delete page</button>
        </form>
    @endif
@endsection
