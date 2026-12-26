@php
    $unread = \App\Models\WebsiteMessage::query()->whereNull('read_at')->count();
    $tabs = [
        'Pages' => ['admin.website.index', ['admin.website.index', 'admin.website.pages.*', 'admin.website.sections.*']],
        'News & events' => ['admin.website.posts.index', ['admin.website.posts.*']],
        'Gallery' => ['admin.website.gallery.index', ['admin.website.gallery.*']],
        'Messages' => ['admin.website.messages.index', ['admin.website.messages.*']],
        'Settings' => ['admin.website.settings.edit', ['admin.website.settings.*']],
    ];
@endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="font-[family-name:var(--font-display)] text-2xl font-bold text-brand sm:text-3xl">{{ $heading }}</h1>
    <a href="{{ $view ?? url('/') }}" target="_blank" rel="noopener" class="erp-btn-accent erp-btn-sm">View website ↗</a>
</div>
<nav class="cms-tabs" aria-label="Website CMS">
    @foreach ($tabs as $label => [$route, $patterns])
        <a href="{{ route($route) }}" class="cms-tab {{ request()->routeIs(...$patterns) ? 'is-active' : '' }}">
            {{ $label }}
            @if ($label === 'Messages' && $unread)
                <span class="cms-count">{{ $unread }}</span>
            @endif
        </a>
    @endforeach
</nav>
