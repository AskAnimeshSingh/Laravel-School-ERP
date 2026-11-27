@props([
    'name' => 'circle',
    'class' => 'h-4 w-4',
])

@php
    $paths = [
        'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1.5 1.5 0 0 1-1.5 1.5H15v-6H9v6H4.5A1.5 1.5 0 0 1 3 20V10.5z"/>',
        'check' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0zM4.5 19.5a7.5 7.5 0 0 1 15 0"/><path stroke-linecap="round" stroke-linejoin="round" d="M18.75 9.75a2.25 2.25 0 1 0 0-4.5"/>',
        'inbox' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h4.386c.69 0 1.308.41 1.576 1.043l.64 1.514A1.75 1.75 0 0 0 10.49 17h3.02a1.75 1.75 0 0 0 1.613-.943l.64-1.514A1.75 1.75 0 0 1 17.364 13.5H21.75M2.25 13.5V7.125A2.625 2.625 0 0 1 4.875 4.5h14.25A2.625 2.625 0 0 1 21.75 7.125V13.5"/>',
        'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3.75 8.25h16.5M4.5 6.75h15A1.5 1.5 0 0 1 21 8.25v10.5A1.5 1.5 0 0 1 19.5 20.25h-15A1.5 1.5 0 0 1 3 18.75V8.25A1.5 1.5 0 0 1 4.5 6.75z"/>',
        'rupee' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h8.25M8.25 10.5h8.25M8.25 6.75A4.5 4.5 0 0 0 12.75 11.25H8.25m0 0L16.5 18.75"/>',
        'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 5.25A2.25 2.25 0 0 1 6.75 3h11.25v15.75H6.75A2.25 2.25 0 0 0 4.5 21V5.25z"/><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 18.75A2.25 2.25 0 0 1 6.75 16.5h11.25"/>',
        'layers' => '<path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8.25 4.5L12 12 3.75 7.5 12 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="m3.75 12 8.25 4.5 8.25-4.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m3.75 16.5 8.25 4.5 8.25-4.5"/>',
        'briefcase' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V5.25A1.5 1.5 0 0 1 10.5 3.75h3A1.5 1.5 0 0 1 15 5.25v1.5M3.75 9.75h16.5v8.25A1.5 1.5 0 0 1 18.75 19.5H5.25a1.5 1.5 0 0 1-1.5-1.5V9.75z"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75 5.4 6.9A1.5 1.5 0 0 1 6.68 6.25h10.64a1.5 1.5 0 0 1 1.28.65l1.65 2.85"/>',
        'wallet' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h16.5A1.5 1.5 0 0 1 20.25 9.75v8.25A1.5 1.5 0 0 1 18.75 19.5H5.25A3 3 0 0 1 2.25 16.5V8.25z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25 4.2 4.95A1.5 1.5 0 0 1 5.48 4.25h9.79a1.5 1.5 0 0 1 1.28.7L18 8.25"/><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 14.25h2.25"/>',
        'bell' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a2.25 2.25 0 0 1-5.714 0M6.75 8.25a5.25 5.25 0 1 1 10.5 0c0 2.062.59 3.27 1.21 4.18.55.81.99 1.45.99 2.32H4.55c0-.87.44-1.51.99-2.32.62-.91 1.21-2.118 1.21-4.18z"/>',
        'award' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 14.25A5.25 5.25 0 1 0 12 3.75a5.25 5.25 0 0 0 0 10.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 13.5-1.25 6.75L12 17.25l4.75 3-1.25-6.75"/>',
        'sun' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5M12 19.5V21M4.5 12H3M21 12h-1.5M6.16 6.16 5.1 5.1M18.9 18.9l-1.06-1.06M6.16 17.84 5.1 18.9M18.9 5.1l-1.06 1.06"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9z"/>',
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 19.5h18M6.75 16.5V10.5M12 16.5V7.5M17.25 16.5v-4.5"/>',
        'activity' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12h3.75l2.25-6 3 12 2.25-6H21"/>',
        'shield' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3.75 19.5 6v5.25c0 4.556-3.03 8.59-7.5 9.75-4.47-1.16-7.5-5.194-7.5-9.75V6L12 3.75z"/>',
        'settings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 3.75h3l.45 2.1a6.8 6.8 0 0 1 1.35.78l2.05-.7 1.5 2.6-1.6 1.4c.10.0.1.2.06.87s0 .59-.06.87l1.6 1.4-1.5 2.6-2.05-.7a6.8 6.8 0 0 1-1.35.78l-.45 2.1h-3l-.45-2.1a6.8 6.8 0 0 1-1.35-.78l-2.05.7-1.5-2.6 1.6-1.4A6 6 0 0 1 6.75 12c0-.3.02-.58.06-.87l-1.6-1.4 1.5-2.6 2.05.7a6.8 6.8 0 0 1 1.35-.78L10.5 3.75z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5z"/>',
        'heart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>',
        'circle' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>',
        'menu' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>',
    ];

    $svg = $paths[$name] ?? $paths['circle'];
@endphp

<svg {{ $attributes->class($class) }} xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
    {!! $svg !!}
</svg>
