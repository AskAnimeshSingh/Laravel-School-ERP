@php
    use App\Services\Website\WebsiteFormat;

    $portals = \App\Services\Website\WebsiteSettings::portals($site);
@endphp
<div class="bg-forest text-xs text-white">
    <div class="wrap wrap-wide flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
        <span lang="hi" class="hidden text-gold md:inline">{{ $site['school_name_hi'] }}</span>
        <nav aria-label="ERP portals" class="ml-auto flex flex-wrap gap-x-4 font-semibold">
            @foreach ($portals as $label => $href)
                <a href="{{ $href }}" rel="nofollow" class="py-1 hover:text-gold">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</div>

<header class="sticky top-0 z-40 border-b border-gold/30 bg-white/95 backdrop-blur">
    <div class="wrap wrap-wide flex flex-wrap items-center justify-between gap-x-2 py-2 lg:flex-nowrap">
        <a href="{{ url('/') }}" class="shrink-0">
            <img src="{{ asset($site['logo_header']) }}" alt="{{ $site['school_name'] }}" width="180" height="64" class="h-12 w-auto sm:h-14 lg:h-12 xl:h-16">
        </a>
        <button type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false" class="btn btn-green lg:hidden">☰ Menu</button>

        <nav id="site-menu" data-menu aria-label="Main" class="hidden max-h-[70vh] w-full overflow-y-auto border-t border-slate-100 lg:block lg:max-h-none lg:w-auto lg:flex-1 lg:overflow-visible lg:border-0">
            <ul class="flex flex-col py-2 lg:flex-row lg:flex-wrap lg:items-center lg:justify-center lg:py-0">
                @foreach ($headerPages as $item)
                    @php $hasChildren = $item->children->isNotEmpty(); @endphp
                    <li class="group relative">
                        <a href="{{ $item->url() }}" @if (url()->current() === $item->url()) aria-current="page" @endif
                           @if ($hasChildren) data-submenu-toggle aria-expanded="false" @endif
                           class="flex items-center justify-between gap-1 whitespace-nowrap px-3 py-3 text-sm font-bold text-forest hover:text-gold aria-[current=page]:text-gold lg:px-1.5 lg:text-[13px] xl:px-3 xl:text-sm">
                            {{ $item->navLabel() }}
                            @if ($hasChildren) <span aria-hidden="true" class="transition-transform group-data-[open]:rotate-180 lg:group-data-[open]:rotate-0">▾</span> @endif
                        </a>
                        @if ($hasChildren)
                            <ul class="hidden border-l-2 border-gold pl-3 group-data-[open]:block lg:invisible lg:absolute lg:left-0 lg:top-full lg:z-50 lg:block lg:w-64 lg:rounded-b-xl lg:border-l-0 lg:border-t-4 lg:bg-white lg:p-2 lg:opacity-0 lg:shadow-xl lg:group-focus-within:visible lg:group-focus-within:opacity-100 lg:group-hover:visible lg:group-hover:opacity-100">
                                <li class="lg:hidden"><a href="{{ $item->url() }}" class="block rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-gold-soft">{{ $item->title }}</a></li>
                                @foreach ($item->children as $child)
                                    <li><a href="{{ $child->url() }}" class="block rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-gold-soft">{{ $child->navLabel() }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
                @if (filled($site['header_button_label']))
                    <li class="px-3 py-2 lg:hidden"><a href="{{ WebsiteFormat::link($site['header_button_url']) }}" class="btn btn-gold w-full">{{ $site['header_button_label'] }}</a></li>
                @endif
            </ul>
        </nav>

        @if (filled($site['header_button_label']))
            <a href="{{ WebsiteFormat::link($site['header_button_url']) }}" class="btn btn-gold shrink-0 whitespace-nowrap max-lg:hidden lg:!px-3 xl:!px-5">{{ $site['header_button_label'] }}</a>
        @endif
    </div>
</header>
