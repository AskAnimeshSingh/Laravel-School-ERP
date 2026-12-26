@php $embed = \App\Services\Website\WebsiteFormat::embedUrl($item->video_url); @endphp
<figure class="card">
    @if ($embed)
        <iframe src="{{ $embed }}" title="{{ $item->title ?: 'School video' }}" loading="lazy" class="aspect-video w-full" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe>
    @elseif ($item->image_path)
        <a href="{{ $item->video_url ?: asset($item->image_path) }}" target="_blank" rel="noopener">
            <img src="{{ asset($item->image_path) }}" alt="{{ $item->title ?: $item->album.' photo' }}" loading="lazy" class="aspect-square w-full object-cover">
        </a>
    @else
        <a href="{{ $item->video_url }}" target="_blank" rel="noopener" class="flex aspect-video items-center justify-center p-4 font-bold text-forest underline">Watch video</a>
    @endif
    @if ($item->title)
        <figcaption class="px-3 py-2 text-sm text-slate-600">{{ $item->title }}</figcaption>
    @endif
</figure>
