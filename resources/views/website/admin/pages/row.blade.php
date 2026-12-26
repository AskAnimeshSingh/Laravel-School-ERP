<li class="erp-card flex flex-wrap items-center gap-3 p-3 {{ $isChild ? 'ml-6 sm:ml-10' : '' }}">
    @include('website.admin.partials.move', ['action' => route('admin.website.pages.move', $page), 'label' => $page->title, 'first' => $first, 'last' => $last])
    <a href="{{ route('admin.website.pages.edit', $page) }}" class="min-w-0 flex-1 basis-40">
        <span class="block font-bold text-brand">{{ $page->title }}</span>
        <span class="block text-xs text-slate-500">/{{ $page->slug === 'home' ? '' : $page->slug }} · {{ $page->sections_count }} {{ Str::plural('section', $page->sections_count) }}</span>
    </a>
    <span class="flex flex-wrap gap-1">
        @if (! $page->is_published)
            <span class="cms-badge !bg-rose-100 !text-rose-700">Hidden</span>
        @endif
        @if ($page->show_in_header)
            <span class="cms-badge">Menu</span>
        @endif
        @if ($page->show_in_footer)
            <span class="cms-badge">Footer</span>
        @endif
    </span>
    <span class="flex">
        <a href="{{ $page->url() }}" target="_blank" rel="noopener" class="erp-btn-secondary erp-btn-sm">View</a>
        <a href="{{ route('admin.website.pages.edit', $page) }}" class="erp-btn-primary erp-btn-sm">Edit</a>
    </span>
</li>
