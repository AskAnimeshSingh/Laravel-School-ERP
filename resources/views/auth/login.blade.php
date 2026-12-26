@php
    $site = app(\App\Services\Website\WebsiteSettings::class)->all();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#02351f">
    <meta name="robots" content="noindex">
    <title>Login — {{ $site['school_name'] }}</title>
    @include('website.partials.favicon')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen !bg-none !bg-[#02351f] lg:!bg-[#fffaf0]">
<div class="flex min-h-svh flex-col lg:grid lg:grid-cols-[1.05fr_1fr]">
    {{-- Emblem only: a short header on phones, the left half on desktop. --}}
    <aside class="relative isolate flex shrink-0 items-center justify-center overflow-hidden bg-[#02351f] px-6 py-7 lg:p-12">
        <div aria-hidden="true" class="absolute inset-0 -z-10 opacity-15 [background:repeating-radial-gradient(circle_at_100%_0,transparent_0_46px,#e0a21b_47px_48px)]"></div>
        <div aria-hidden="true" class="absolute -bottom-40 -left-40 -z-10 h-96 w-96 rounded-full bg-[#0a4d31] blur-3xl"></div>

        <div class="rounded-t-full rounded-b-2xl border-2 border-[#e0a21b] px-6 pb-4 pt-7 lg:rounded-b-3xl lg:px-16 lg:pb-14 lg:pt-20">
            <img src="{{ asset($site['logo_footer']) }}" alt="{{ $site['school_name'] }}" width="512" height="512" class="h-28 w-auto lg:h-72">
        </div>
    </aside>

    <main class="relative flex flex-1 flex-col items-center rounded-t-[2rem] bg-white px-6 pb-8 pt-8 lg:justify-center lg:rounded-none lg:bg-[#fffaf0] lg:px-4 lg:py-10">
        <div class="w-full max-w-md">
            <div class="lg:rounded-3xl lg:border lg:border-[#ece6d6] lg:border-t-4 lg:border-t-[#e0a21b] lg:bg-white lg:p-10 lg:shadow-[0_24px_60px_rgb(2_53_31/0.12)]">
                <img src="{{ asset($site['logo_header']) }}" alt="" width="240" height="86" class="mx-auto mb-8 hidden h-auto w-56 lg:block">
                <h1 class="text-center font-[family-name:var(--font-display)] text-2xl font-bold text-[#02351f] lg:text-left">Welcome back</h1>
                <p class="mt-1 text-center text-sm text-slate-500 lg:text-left">Sign in to {{ $site['school_name'] }}</p>

                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', app()->isLocal() ? 'management1@school.test' : '') }}" autocomplete="username" required autofocus
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base outline-none focus:border-[#02351f] focus:ring-4 focus:ring-[#02351f]/10">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
                        <div class="relative">
                            <input id="password" type="password" name="password" value="{{ app()->isLocal() ? 'password' : '' }}" autocomplete="current-password" required
                                   class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-4 pr-14 text-base outline-none focus:border-[#02351f] focus:ring-4 focus:ring-[#02351f]/10">
                            <button type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password" class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-4 text-slate-500 hover:text-[#02351f]">
                                <svg data-eye aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg data-eye-off aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="hidden h-5 w-5"><path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.7 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 4.4-1M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/></svg>
                            </button>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-[#02351f]"> Remember me
                    </label>
                    @error('email')
                        <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="w-full cursor-pointer rounded-xl bg-[#02351f] py-3.5 font-bold text-white transition hover:bg-[#0a4d31] focus-visible:ring-4 focus-visible:ring-[#e0a21b]">Login</button>
                </form>

                @if (app()->isLocal())
                    <p class="mt-5 rounded-xl bg-[#fbefd0] px-4 py-2.5 text-center text-xs leading-5 text-[#02351f]"><span class="font-bold">Demo login</span><br>management1@school.test · password</p>
                @endif
            </div>
            <p class="mt-6 text-center text-sm"><a href="{{ url('/') }}" class="font-semibold text-[#02351f] hover:underline">&larr; Back to school website</a></p>
        </div>
    </main>
</div>
<script>
    document.querySelector('[data-password-toggle]').addEventListener('click', (event) => {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        const button = event.currentTarget;
        button.querySelector('[data-eye]').classList.toggle('hidden', show);
        button.querySelector('[data-eye-off]').classList.toggle('hidden', !show);
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
</script>
</body>
</html>
