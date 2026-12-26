@php
    use App\Services\Website\WebsiteFormat;

    $slides = $slider->items ?? [];
@endphp
<section class="hero" data-slider aria-roledescription="carousel" aria-label="{{ $slider->heading ?: 'Highlights' }}">
    <div class="hero-pattern" aria-hidden="true"></div>
    <div class="wrap relative pb-6 pt-8 lg:px-20 lg:pt-14">
        <div class="grid">
            @foreach ($slides as $slide)
                <div class="hero-slide {{ $loop->first ? 'is-active' : '' }}" data-slide role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ count($slides) }}">
                    <div class="order-2 lg:order-1">
                        {{-- One h1 per page: the first slide carries it. --}}
                        <{{ $loop->first ? 'h1' : 'h2' }} class="text-3xl font-bold !text-white sm:text-5xl xl:text-6xl">{{ $slide['title'] }}</{{ $loop->first ? 'h1' : 'h2' }}>
                        @if (filled($slide['text']))
                            <p class="mt-4 max-w-xl text-base text-emerald-50 sm:text-lg">{{ $slide['text'] }}</p>
                        @endif
                        @if (filled($slide['link_label'] ?? null))
                            <a href="{{ WebsiteFormat::link($slide['link_url'] ?? '') }}" class="btn btn-gold mt-7">{{ $slide['link_label'] }} <span aria-hidden="true" class="ml-2">→</span></a>
                        @endif
                    </div>
                    <div class="order-1 lg:order-2">
                        <div class="hero-arch">
                            <div class="hero-arch-inner">
                                @if (! empty($slide['image']))
                                    <img src="{{ asset($slide['image']) }}" alt="" width="1200" height="800" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif class="hero-photo">
                                @else
                                    <img src="{{ asset($site['logo_footer']) }}" alt="" width="512" height="512" class="h-3/4 w-auto">
                                @endif
                            </div>
                            <img src="{{ asset($site['logo_footer']) }}" alt="" width="96" height="96" class="hero-seal">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if (count($slides) > 1)
            <div class="mt-8 grid grid-flow-col gap-2 sm:gap-4">
                @foreach ($slides as $slide)
                    <button type="button" class="hero-tab {{ $loop->first ? 'is-active' : '' }}" data-slide-to="{{ $loop->index }}" aria-label="Show slide {{ $loop->iteration }}: {{ $slide['title'] }}" @if ($loop->first) aria-current="true" @endif>
                        <span class="hero-bar"><span></span></span>
                        <span class="mt-2 hidden truncate md:block">{{ $slide['title'] }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if (count($slides) > 1)
        <button type="button" data-slider-prev aria-label="Previous slide" class="hero-arrow left-1 sm:left-3"><span aria-hidden="true">‹</span></button>
        <button type="button" data-slider-next aria-label="Next slide" class="hero-arrow right-1 sm:right-3"><span aria-hidden="true">›</span></button>
    @endif
</section>
