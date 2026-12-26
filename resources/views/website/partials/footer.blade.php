@php
    $social = array_filter(['Facebook' => $site['facebook_url'], 'Instagram' => $site['instagram_url'], 'YouTube' => $site['youtube_url']]);
    $whatsapp = preg_replace('/\D/', '', (string) $site['whatsapp']);
    $portals = \App\Services\Website\WebsiteSettings::portals($site);
    // Policy pages sit in the bottom bar, the rest under Quick links.
    [$legalPages, $linkPages] = $footerPages->partition(fn ($page) => in_array($page->slug, ['privacy-policy', 'terms'], true));
@endphp
<footer class="border-t-4 border-gold bg-forest text-sm text-emerald-50">
    <div class="wrap grid gap-10 py-12 md:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <p class="footer-title">{{ $site['footer_about_title'] }}</p>
            <p class="mt-4 leading-7 text-emerald-100/80">{{ $site['footer_about'] }}</p>
            @if ($social)
                <ul class="mt-5 flex flex-wrap gap-2">
                    @foreach ($social as $label => $href)
                        <li><a href="{{ $href }}" rel="noopener" target="_blank" class="inline-block rounded-full border border-white/20 px-4 py-2 hover:border-gold hover:text-gold">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav aria-label="Footer" class="lg:col-span-4 lg:pl-6">
            <p class="footer-title">{{ $site['footer_links_title'] }}</p>
            <ul class="mt-4 grid grid-cols-2 gap-x-6 gap-y-3">
                @foreach ($linkPages as $item)
                    <li><a href="{{ $item->url() }}" class="hover:text-gold"><span aria-hidden="true" class="mr-2 text-gold">›</span>{{ $item->navLabel() }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="md:col-span-2 lg:col-span-4">
            <p class="footer-title">{{ $site['footer_contact_title'] }}</p>
            <address class="mt-4 space-y-3 not-italic">
                <p class="footer-row"><x-website-icon name="pin" />{{ $site['address'] }} {{ $site['postal_code'] }}</p>
                @if (filled($site['phone']))
                    <p class="footer-row"><x-website-icon name="phone" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="hover:text-gold">{{ $site['phone'] }}</a></p>
                @endif
                @if ($whatsapp)
                    <p class="footer-row"><x-website-icon name="chat" /><a href="https://wa.me/{{ strlen($whatsapp) === 10 ? '91'.$whatsapp : $whatsapp }}" rel="noopener" class="hover:text-gold">WhatsApp us</a></p>
                @endif
                @if (filled($site['email']))
                    <p class="footer-row"><x-website-icon name="mail" /><a href="mailto:{{ $site['email'] }}" class="break-all hover:text-gold">{{ $site['email'] }}</a></p>
                @endif
                @if (filled($site['office_hours']))
                    <p class="footer-row"><x-website-icon name="clock" />{{ $site['office_hours'] }}</p>
                @endif
            </address>
        </div>
    </div>

    {{-- White, because the header logo has a white background and dark lettering. --}}
    <div class="bg-white">
        <div class="wrap flex flex-col items-center gap-5 py-6 lg:flex-row lg:justify-between">
            <a href="{{ url('/') }}">
                <img src="{{ asset($site['logo_header']) }}" alt="{{ $site['school_name'] }}" width="260" height="93" loading="lazy" class="h-auto w-64 max-w-full mix-blend-multiply">
            </a>
            <ul aria-label="ERP login" class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                @foreach ($portals as $label => $href)
                    <li><a href="{{ $href }}" rel="nofollow" class="btn w-full whitespace-nowrap {{ $loop->first ? 'btn-gold' : 'btn-green' }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="py-4 text-xs text-emerald-100/70">
        <div class="wrap flex flex-col items-center gap-3 text-center md:flex-row md:justify-between">
            <p>© {{ date('Y') }} {{ $site['school_name'] }}. {{ $site['footer_note'] }}</p>
            <ul class="flex gap-5">
                @foreach ($legalPages as $item)
                    <li><a href="{{ $item->url() }}" class="hover:text-gold">{{ $item->title }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
