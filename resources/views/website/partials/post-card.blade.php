<article class="card">
    @if ($post->image_path)
        <img src="{{ asset($post->image_path) }}" alt="{{ $post->title }}" loading="lazy" class="aspect-video w-full object-cover">
    @endif
    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs font-bold uppercase tracking-wide text-gold">
            {{ \App\Models\WebsitePost::TYPES[$post->type] ?? $post->type }}
            @if ($date = $post->event_date ?? $post->published_at)
                · <time datetime="{{ $date->toDateString() }}">{{ $date->format('d M Y') }}</time>
            @endif
        </p>
        <h3 class="mt-2 text-lg font-bold"><a href="{{ route('website.post', $post->slug) }}" class="hover:underline">{{ $post->title }}</a></h3>
        @if ($post->excerpt)
            <p class="mt-2 text-sm text-slate-600">{{ $post->excerpt }}</p>
        @endif
    </div>
</article>
