@php
    use App\Services\Website\WebsiteFormat;

    $section = match ($post->type) {
        'event' => ['Events and Celebrations', url('events')],
        'achievement' => ['Achievements', url('achievements')],
        default => ['News and Notices', url('news')],
    };

    $schemas = [array_filter($post->type === 'event' && $post->event_date ? [
        '@type' => 'Event',
        'name' => $post->title,
        'startDate' => $post->event_date->toDateString(),
        'description' => $post->excerpt,
        'image' => $post->image_path ? asset($post->image_path) : null,
        'location' => ['@type' => 'Place', 'name' => $site['school_name'], 'address' => $site['address']],
    ] : [
        '@type' => 'NewsArticle',
        'headline' => $post->title,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at?->toIso8601String(),
        'image' => $post->image_path ? asset($post->image_path) : null,
        'publisher' => ['@id' => url('/').'#school'],
    ])];
@endphp
@extends('website.layouts.site', [
    'metaTitle' => $post->title.' | '.$site['school_name'],
    'metaDescription' => $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags(WebsiteFormat::markdown($post->body)), 160),
    'shareImage' => $post->image_path,
    'breadcrumbs' => [['Home', url('/')], $section, [$post->title, url()->current()]],
    'schemas' => $schemas,
])

@section('content')
    <article class="wrap py-10">
        <div class="mx-auto max-w-3xl">
            <p class="text-sm"><a href="{{ $section[1] }}" class="font-bold text-forest hover:underline">← {{ $section[0] }}</a></p>
            <h1 class="mt-4 text-3xl font-bold sm:text-4xl">{{ $post->title }}</h1>
            @if ($date = $post->event_date ?? $post->published_at)
                <p class="mt-2 text-sm text-slate-500"><time datetime="{{ $date->toDateString() }}">{{ $date->format('d M Y') }}</time></p>
            @endif
            @if ($post->image_path)
                <img src="{{ asset($post->image_path) }}" alt="{{ $post->title }}" class="mt-6 w-full rounded-2xl">
            @endif
            <div class="rich mt-6">{!! WebsiteFormat::markdown($post->body) !!}</div>
            @if ($post->attachment_path)
                <a href="{{ asset($post->attachment_path) }}" target="_blank" rel="noopener" class="btn btn-green mt-6">Download notice (PDF)</a>
            @endif
        </div>
        @if ($related->isNotEmpty())
            <h2 class="section-title mt-14">{{ $site['more_updates_title'] }}</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)
                    @include('website.partials.post-card', ['post' => $item])
                @endforeach
            </div>
        @endif
    </article>
@endsection
