@php
    use App\Services\Website\WebsiteFormat;

    $metaDescription = $metaDescription ?: $site['footer_about'];
    $canonical = url()->current();
    $shareImage = asset($shareImage ?: $site['share_image']);
    $sameAs = array_values(array_filter([$site['facebook_url'], $site['instagram_url'], $site['youtube_url']]));

    $school = array_filter([
        '@type' => 'School',
        '@id' => url('/').'#school',
        'name' => $site['school_name'],
        'alternateName' => $site['school_name_hi'],
        'url' => url('/'),
        'logo' => asset('uploads/website/brand/favicon-512.png'),
        'image' => asset($site['share_image']),
        'description' => $site['footer_about'],
        'telephone' => $site['phone'],
        'email' => $site['email'],
        'sameAs' => $sameAs,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $site['address'],
            'addressLocality' => $site['locality'],
            'addressRegion' => $site['state'],
            'postalCode' => $site['postal_code'],
            'addressCountry' => 'IN',
        ]),
    ]);

    $crumbs = collect($breadcrumbs)->values()->map(fn (array $crumb, int $index): array => [
        '@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb[0], 'item' => $crumb[1],
    ])->all();

    $graph = [$school, ...($schemas ?? [])];

    if (count($crumbs) > 1) {
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
    }

    // Built here because Blade would compile "@context" outside a PHP block.
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="en_IN">
<meta property="og:site_name" content="{{ $site['school_name'] }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $shareImage }}">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json">{!! $jsonLd !!}</script>
