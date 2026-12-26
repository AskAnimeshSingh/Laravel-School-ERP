@php
    use App\Services\Website\WebsiteFormat;

    $items = $section->items ?? [];
    $embed = WebsiteFormat::embedUrl($section->video_url);
    $dark = $section->type === 'cta';
@endphp
<section class="py-12 sm:py-16 {{ $dark ? 'bg-forest' : ($loop->even ? 'bg-cream' : 'bg-white') }}">
    <div class="wrap">
        @if ($section->type === 'image_text')
            <div class="grid items-center gap-8 lg:grid-cols-2">
                @if ($section->image_path)
                    <img src="{{ asset($section->image_path) }}" alt="{{ $section->heading }}" loading="lazy" class="w-full rounded-2xl object-cover shadow-lg">
                @else
                    <div class="flex items-center justify-center rounded-2xl bg-gold-soft p-10">
                        <img src="{{ asset($site['logo_footer']) }}" alt="" loading="lazy" class="h-56 w-auto">
                    </div>
                @endif
                <div>
                    @if ($section->heading)
                        <h2 class="section-title">{{ $section->heading }}</h2>
                    @endif
                    @if ($section->subheading)
                        <p class="mt-3 text-lg text-slate-600">{{ $section->subheading }}</p>
                    @endif
                    <div class="rich mt-4">{!! WebsiteFormat::markdown($section->body) !!}</div>
                    @if ($section->button_label)
                        <a href="{{ WebsiteFormat::link($section->button_url) }}" class="btn btn-green mt-6">{{ $section->button_label }}</a>
                    @endif
                </div>
            </div>
        @else
            @php $centered = in_array($section->type, ['cards', 'stats', 'cta', 'video', 'latest_news', 'upcoming_events', 'gallery_preview'], true); @endphp
            <div class="{{ $centered ? 'center mx-auto max-w-3xl text-center' : 'mx-auto max-w-3xl' }}">
                @if ($section->heading)
                    <h2 class="section-title {{ $dark ? '!text-white' : '' }}">{{ $section->heading }}</h2>
                @endif
                @if ($section->subheading)
                    <p class="mt-3 text-lg {{ $dark ? 'text-emerald-100' : 'text-slate-600' }}">{{ $section->subheading }}</p>
                @endif
                @if ($section->body)
                    <div class="rich mt-4 {{ $dark ? 'text-emerald-50' : '' }}">{!! WebsiteFormat::markdown($section->body) !!}</div>
                @endif
            </div>

            @if ($section->type === 'cards')
                <div class="mt-8 flex flex-wrap justify-center gap-6">
                    @foreach ($items as $item)
                        <article class="card w-full sm:w-[calc(50%-0.75rem)] lg:w-[calc(33.333%-1rem)]">
                            @if (! empty($item['image']))
                                <img src="{{ asset($item['image']) }}" alt="{{ $item['title'] }}" loading="lazy" class="aspect-video w-full object-cover">
                            @endif
                            <div class="border-t-4 border-gold p-6">
                                <h3 class="text-xl font-bold">{{ $item['title'] }}</h3>
                                <p class="mt-2 text-slate-600">{{ $item['text'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @elseif ($section->type === 'stats')
                <dl class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($items as $item)
                        <div class="card items-center p-6 text-center">
                            <dt class="font-[family-name:var(--font-display)] text-3xl font-bold text-forest">{{ $item['title'] }}</dt>
                            <dd class="mt-1 text-sm text-slate-600">{{ $item['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @elseif ($section->type === 'faq')
                <div class="mx-auto mt-8 max-w-3xl space-y-3">
                    @foreach ($items as $item)
                        <details class="card p-5">
                            <summary class="cursor-pointer font-bold text-forest">{{ $item['title'] }}</summary>
                            <p class="mt-3 text-slate-600">{{ $item['text'] }}</p>
                        </details>
                    @endforeach
                </div>
            @elseif ($section->type === 'video')
                <div class="mx-auto mt-8 max-w-4xl overflow-hidden rounded-2xl shadow-lg">
                    @if ($section->video_path)
                        <video controls preload="metadata" class="w-full" @if ($section->image_path) poster="{{ asset($section->image_path) }}" @endif>
                            <source src="{{ asset($section->video_path) }}" type="video/mp4">
                        </video>
                    @elseif ($embed)
                        <iframe src="{{ $embed }}" title="{{ $section->heading ?: 'School video' }}" loading="lazy" class="aspect-video w-full" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe>
                    @endif
                </div>
            @elseif (in_array($section->type, ['latest_news', 'upcoming_events'], true))
                @php $posts = $section->type === 'latest_news' ? $latestNews : $events; @endphp
                @if ($posts->isEmpty())
                    <p class="mt-6 text-center text-slate-500">New updates will appear here soon.</p>
                @else
                    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($posts as $post)
                            @include('website.partials.post-card', ['post' => $post])
                        @endforeach
                    </div>
                @endif
            @elseif ($section->type === 'gallery_preview')
                @if ($galleryPreview->isEmpty())
                    <p class="mt-6 text-center text-slate-500">Photographs from school life will appear here soon.</p>
                @else
                    <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        @foreach ($galleryPreview as $item)
                            @include('website.partials.gallery-item', ['item' => $item])
                        @endforeach
                    </div>
                @endif
            @endif

            @if ($section->type !== 'video' && $section->image_path)
                <img src="{{ asset($section->image_path) }}" alt="{{ $section->heading }}" loading="lazy" class="mx-auto mt-8 w-full max-w-4xl rounded-2xl shadow-lg">
            @endif

            @if ($section->button_label)
                <div class="mt-8 text-center">
                    <a href="{{ WebsiteFormat::link($section->button_url) }}" class="btn {{ $dark ? 'btn-gold' : 'btn-green' }}">{{ $section->button_label }}</a>
                </div>
            @endif
        @endif
    </div>
</section>
