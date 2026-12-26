@extends('layouts.app')
@section('title', 'Edit section')
@section('content')
    @include('website.admin.partials.nav', ['heading' => \App\Models\WebsiteSection::TYPES[$section->type] ?? 'Section', 'view' => $section->page->url()])
    <p class="mb-3 text-sm"><a href="{{ route('admin.website.pages.edit', $section->page) }}" class="font-bold text-brand underline">← Back to “{{ $section->page->title }}”</a></p>
    @php
        [$titleLabel, $textLabel] = match ($section->type) {
            'slider' => ['Slide heading', 'Slide text'],
            'faq' => ['Question', 'Answer'],
            'stats' => ['Big number or word', 'Label'],
            default => ['Card title', 'Card text'],
        };
        $entry = ['section' => $section, 'titleLabel' => $titleLabel, 'textLabel' => $textLabel];
        // A section that has never been saved is shown on the website once saved.
        $visible = $section->is_active || $section->updated_at->equalTo($section->created_at);
    @endphp
    <form method="POST" action="{{ route('admin.website.sections.update', $section) }}" enctype="multipart/form-data" class="erp-card space-y-4 p-4 sm:p-5">
        @csrf @method('PUT')
        @include('website.admin.partials.field', ['name' => 'heading', 'label' => $section->type === 'slider' ? 'Name (only you see this)' : 'Heading', 'value' => $section->heading, 'type' => 'text', 'required' => false, 'class' => ''])
        @if ($section->has('subheading'))
            @include('website.admin.partials.field', ['name' => 'subheading', 'label' => 'Sub-heading (optional)', 'value' => $section->subheading, 'type' => 'text', 'required' => false, 'class' => ''])
        @endif
        @if ($section->has('body'))
            @include('website.admin.partials.field', ['name' => 'body', 'label' => 'Text', 'value' => $section->body, 'type' => 'textarea', 'rows' => 6, 'class' => '', 'hint' => 'Markdown: **bold**, - list item, [link](https://…)'])
        @endif
        @if ($section->has('video'))
            @include('website.admin.partials.field', ['name' => 'video_url', 'label' => 'YouTube or Vimeo link', 'value' => $section->video_url, 'type' => 'url', 'required' => false, 'class' => ''])
            <div>
                <label class="mb-1 block text-sm font-medium" for="f-video">Or upload an MP4 video</label>
                <input id="f-video" type="file" name="video_path" accept="video/mp4" class="erp-input">
                <p class="mt-1 text-xs text-slate-500">Server upload limit: {{ ini_get('upload_max_filesize') }}.</p>
                @if ($section->video_path)
                    <label class="mt-2 flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="remove_video_path" value="1"> Remove uploaded video</label>
                @endif
            </div>
        @endif
        @if ($section->has('image'))
            @include('website.admin.partials.image', ['name' => 'image_path', 'label' => $section->type === 'video' ? 'Video cover picture' : 'Picture', 'path' => $section->image_path])
        @endif

        @if ($section->has('items'))
            <div>
                <h2 class="erp-card-title">{{ $section->type === 'slider' ? 'Slides' : 'Entries' }}</h2>
                @if ($section->type === 'slider')
                    <p class="mt-1 text-sm text-slate-500">Slides change every 5 seconds. Three or four work best.</p>
                @endif
            </div>
            <div class="space-y-2" data-entries>
                @foreach ($section->items ?? [] as $i => $item)
                    @include('website.admin.sections.entry', $entry + ['i' => $i, 'item' => $item, 'open' => false])
                @endforeach
            </div>
            <template data-entry-template>
                @include('website.admin.sections.entry', $entry + ['i' => '__INDEX__', 'item' => [], 'open' => true])
            </template>
            <button type="button" class="erp-btn-secondary" data-entry-add>+ Add {{ $section->type === 'slider' ? 'slide' : 'entry' }}</button>
        @endif

        @if ($section->has('button'))
            <div class="grid gap-4 md:grid-cols-2">
                @include('website.admin.partials.field', ['name' => 'button_label', 'label' => 'Button text (optional)', 'value' => $section->button_label, 'type' => 'text', 'required' => false, 'class' => ''])
                @include('website.admin.partials.field', ['name' => 'button_url', 'label' => 'Button link (e.g. contact or https://…)', 'value' => $section->button_url, 'type' => 'text', 'required' => false, 'class' => ''])
            </div>
        @endif

        <div class="cms-save">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $visible))> Visible on website</label>
            <button class="erp-btn-primary">Save section</button>
        </div>
    </form>

    @if ($section->has('items'))
        <script>
            (() => {
                const list = document.querySelector('[data-entries]');
                const template = document.querySelector('[data-entry-template]');
                let next = {{ count($section->items ?? []) }};

                document.querySelector('[data-entry-add]').addEventListener('click', () => {
                    list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', next++));
                    list.lastElementChild.querySelector('input').focus();
                });

                // Entries are saved in the order they appear on screen.
                list.addEventListener('click', (event) => {
                    const button = event.target.closest('[data-entry-up], [data-entry-down]');

                    if (!button) return;

                    event.preventDefault();
                    const entry = button.closest('[data-entry]');

                    if (button.hasAttribute('data-entry-up')) {
                        entry.previousElementSibling?.before(entry);
                    } else {
                        entry.nextElementSibling?.after(entry);
                    }
                });
            })();
        </script>
    @endif
@endsection
