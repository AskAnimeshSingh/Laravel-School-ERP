<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#02351f">
    @include('website.partials.seo')
    @include('website.partials.favicon')
    @fonts
    @vite(['resources/css/website.css', 'resources/js/website.js'])
</head>
<body>
    <a href="#content" class="btn btn-gold sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50">Skip to content</a>
    @include('website.partials.header')
    <main id="content">
        @yield('content')
    </main>
    @include('website.partials.footer')
</body>
</html>
