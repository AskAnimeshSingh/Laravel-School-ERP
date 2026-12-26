@php
    use App\Services\Website\WebsiteFormat;

    $isHome = $page->slug === 'home';
    // A slider section takes the place of the top banner.
    $slider = $page->sections->first(fn ($section) => $section->type === 'slider' && filled($section->items));
    $breadcrumbs = array_values(array_filter([
        ['Home', url('/')],
        $page->parent ? [$page->parent->title, $page->parent->url()] : null,
        $isHome ? null : [$page->title, $page->url()],
    ]));

    $schemas = [];
    $questions = $page->sections->where('type', 'faq')->flatMap(fn ($section) => $section->items ?? [])
        ->filter(fn (array $item): bool => filled($item['title']) && filled($item['text']));

    if ($questions->isNotEmpty()) {
        $schemas[] = [
            '@type' => 'FAQPage',
            'mainEntity' => $questions->map(fn (array $item): array => [
                '@type' => 'Question', 'name' => $item['title'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['text']],
            ])->values()->all(),
        ];
    }
@endphp
@extends('website.layouts.site', [
    'metaTitle' => $page->meta_title ?: ($isHome ? $site['school_name'] : $page->title.' | '.$site['school_name']),
    'metaDescription' => $page->meta_description ?: $page->hero_subtitle,
    'shareImage' => $page->og_image ?: $page->hero_image,
    'breadcrumbs' => $breadcrumbs,
    'schemas' => $schemas,
])

@section('content')
    @if ($slider)
        @include('website.partials.hero-slider')
    @else
    <div class="relative isolate overflow-hidden bg-forest text-white">
        @if ($page->hero_image)
            <img src="{{ asset($page->hero_image) }}" alt="" fetchpriority="high" class="absolute inset-0 -z-10 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-forest/75"></div>
        @else
            <img src="{{ asset($site['logo_footer']) }}" alt="" width="512" height="512" class="absolute right-2 top-1/2 -z-10 w-auto -translate-y-1/2 sm:right-8 {{ $isHome ? 'h-64 opacity-10 lg:h-80 lg:opacity-100' : 'h-[80%] opacity-10' }}">
        @endif
        <div class="wrap {{ $isHome ? 'py-20 sm:py-28' : 'py-10 sm:py-14' }}">
            <h1 class="max-w-3xl font-bold !text-white {{ $isHome ? 'text-4xl sm:text-5xl lg:text-6xl' : 'text-3xl sm:text-4xl' }}">{{ $page->hero_title ?: $page->title }}</h1>
            @if ($page->hero_subtitle)
                <p class="mt-4 max-w-2xl text-lg text-emerald-50">{{ $page->hero_subtitle }}</p>
            @endif
            @if ($isHome)
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ url('admissions') }}" class="btn btn-gold">Admissions</a>
                    <a href="{{ url('about') }}" class="btn btn-outline">About the School</a>
                </div>
            @endif
        </div>
    </div>

    @endif

    @if ($page->body)
        <div class="wrap py-12">
            <div class="rich mx-auto max-w-3xl">{!! WebsiteFormat::markdown($page->body) !!}</div>
        </div>
    @endif

    @foreach ($page->sections->where('type', '!=', 'slider')->values() as $section)
        @include('website.partials.section', ['section' => $section])
    @endforeach

    @if ($subPages->isNotEmpty())
        <nav aria-label="In this section" class="wrap py-12">
            <h2 class="section-title">{{ $site['subpages_title'] }}</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($subPages as $child)
                    <a href="{{ $child->url() }}" class="card p-5 hover:border-gold">
                        <span class="font-[family-name:var(--font-display)] text-lg font-bold text-forest">{{ $child->title }} →</span>
                        @if ($child->hero_subtitle)
                            <span class="mt-2 text-sm text-slate-600">{{ $child->hero_subtitle }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    @if ($listing)
        <div class="wrap py-12">
            @if ($listing->isEmpty())
                <p class="text-center text-slate-500">Nothing has been published here yet. Please check back soon.</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($listing as $post)
                        @include('website.partials.post-card', ['post' => $post])
                    @endforeach
                </div>
                <div class="mt-8">{{ $listing->links('website.partials.pagination') }}</div>
            @endif
        </div>
    @endif

    @if ($page->template === 'gallery')
        <div class="wrap py-12">
            @forelse ($albums as $album => $items)
                <h2 class="section-title mt-8 first:mt-0">{{ $album }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($items as $item)
                        @include('website.partials.gallery-item', ['item' => $item])
                    @endforeach
                </div>
            @empty
                <p class="text-center text-slate-500">Photographs will be added soon.</p>
            @endforelse
        </div>
    @endif

    @if ($page->template === 'contact')
        @include('website.partials.contact')
    @endif
@endsection
