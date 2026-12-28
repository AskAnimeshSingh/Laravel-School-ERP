<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-base" content="{{ rtrim(url('/'), '/') }}">
    <meta name="theme-color" content="#02351f">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    @include('website.partials.favicon')
    <link rel="manifest" href="{{ route('manifest') }}">
    <title>@yield('title', 'Dashboard') — {{ $schoolName ?? config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="erp-shell" data-app-shell>
    <div class="erp-sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>

    <aside class="erp-sidebar" data-sidebar>
        <div class="flex items-center gap-3 border-b border-white/10 px-3 py-4">
            @php $brand = app(\App\Services\Website\WebsiteSettings::class)->all(); @endphp
            <a href="{{ route('dashboard') }}" class="erp-brand-logo">
                <img src="{{ asset($brand['logo_header']) }}" alt="{{ $schoolName ?? 'School ERP' }}" width="220" height="78" class="h-auto max-h-16 w-full object-contain">
            </a>
            <a href="{{ route('dashboard') }}" class="erp-brand-mark" aria-label="Dashboard">
                <img src="{{ asset($brand['logo_footer']) }}" alt="" class="h-full w-full object-contain">
            </a>
            <button type="button" class="erp-btn erp-btn-ghost erp-btn-sm border-white/20 text-slate-200 lg:hidden" data-mobile-sidebar-close aria-label="Close menu">✕</button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-4" data-sidebar-nav>
            @foreach (($sidebar ?? []) as $item)
                <a href="{{ $item['href'] ?? '#' }}"
                   class="sidebar-link {{ ! empty($item['active']) ? 'sidebar-link-active' : '' }}"
                   title="{{ $item['label'] }}">
                    <span class="sidebar-icon">
                        <x-icon :name="$item['icon'] ?? 'circle'" class="h-4 w-4" />
                    </span>
                    <span class="sidebar-link-text truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
        {{-- Inline so the menu is back in place before the page is painted. --}}
        <script>
            (() => {
                const nav = document.querySelector('[data-sidebar-nav]');
                const active = nav.querySelector('.sidebar-link-active');
                nav.scrollTop = Number(sessionStorage.getItem('erp.sidebar.scroll') || 0);

                // Arriving from a link elsewhere: still bring the current item into view.
                if (active && nav.clientHeight) {
                    const item = active.getBoundingClientRect();
                    const box = nav.getBoundingClientRect();

                    if (item.top < box.top || item.bottom > box.bottom) {
                        nav.scrollTop += item.top - box.top - (box.height - item.height) / 2;
                    }
                }

                window.addEventListener('pagehide', () => sessionStorage.setItem('erp.sidebar.scroll', nav.scrollTop));
            })();
        </script>

        <div class="border-t border-white/10 px-3 py-3 text-xs text-slate-400">
            <div class="mb-2 flex gap-2 sm:hidden">
                <form method="POST" action="{{ route('locale.switch') }}" class="flex-1">
                    @csrf
                    <button name="locale" value="{{ app()->getLocale() === 'hi' ? 'en' : 'hi' }}" class="erp-btn erp-btn-ghost erp-btn-sm w-full border-white/20 text-slate-200">{{ app()->getLocale() === 'hi' ? 'English' : 'हिन्दी' }}</button>
                </form>
                <a href="{{ route('password.edit') }}" class="erp-btn erp-btn-ghost erp-btn-sm flex-1 border-white/20 text-slate-200">{{ __('Password') }}</a>
            </div>
            @unless (auth()->user()->hasRole('parent', 'student'))
            <div class="sidebar-footer-text">WhatsApp Bridge ·
                @if (($whatsappBridgeStatus ?? 'NOT LINKED') === 'LIVE')
                    <span class="text-emerald-300">LIVE</span>
                @else
                    <span class="text-rose-300">NOT LINKED</span>
                @endif
            </div>
            @endunless
            <button type="button" class="erp-btn erp-btn-ghost erp-btn-sm mt-2 hidden w-full border-white/20 text-slate-200 lg:inline-flex" data-sidebar-toggle>
                <span data-sidebar-toggle-label>{{ __('Collapse') }}</span>
            </button>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="erp-topbar">
            <div class="erp-topbar-row">
                <button type="button" class="erp-icon-btn cursor-pointer lg:!hidden" data-mobile-sidebar aria-label="Open menu">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
                </button>
                <button type="button" class="erp-btn-secondary erp-btn-sm hidden shrink-0 lg:inline-flex" data-sidebar-toggle title="Collapse sidebar">☰</button>

                <div class="erp-topbar-search {{ auth()->user()->hasRole('parent', 'student') ? 'invisible' : '' }}">
                    <input data-global-search type="search" class="erp-input" placeholder="{{ __('Search… Ctrl+/') }}">
                    <div data-search-results class="absolute left-0 right-0 z-30 mt-1 hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"></div>
                </div>

                <div class="erp-topbar-extras">
                    @if (($academicSessions ?? collect())->isNotEmpty())
                        <x-session-switcher :sessions="$academicSessions" :current="$currentAcademicSession ?? null" class="shrink-0" />
                    @endif

                    <div data-live-clock class="hidden text-right text-xs text-slate-600 xl:block">
                        <div data-clock-date class="font-semibold">{{ now('Asia/Kolkata')->format('D, d-m-Y') }}</div>
                        <div data-clock-time>{{ now('Asia/Kolkata')->format('h:i:s a') }}</div>
                    </div>

                    <span class="hidden rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold tracking-wide text-emerald-700 shadow-sm md:inline">LIVE</span>
                </div>

                <form method="POST" action="{{ route('locale.switch') }}" class="hidden shrink-0 sm:block">
                    @csrf
                    <button name="locale" value="{{ app()->getLocale() === 'hi' ? 'en' : 'hi' }}" class="erp-icon-btn text-xs font-bold" title="{{ app()->getLocale() === 'hi' ? 'English' : 'हिन्दी' }}" aria-label="Change language">{{ app()->getLocale() === 'hi' ? 'EN' : 'हि' }}</button>
                </form>

                <a href="{{ route('notifications.index') }}" class="erp-icon-btn" title="Notifications" aria-label="Notifications">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    @if (($unreadNotificationCount ?? 0) > 0)
                        <span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 text-[10px] text-white">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                    @endif
                </a>

                <div class="erp-topbar-user items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 shadow-sm">
                    <div class="flex h-8 w-8 items-center justify-center rounded-full erp-avatar text-xs font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="leading-tight">
                        <div class="max-w-[7rem] truncate text-xs font-semibold">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] uppercase tracking-wide text-slate-500">{{ auth()->user()->role?->name }}</div>
                    </div>
                </div>

                <a href="{{ route('password.edit') }}" class="erp-icon-btn !hidden sm:!flex" title="Change password" aria-label="Change password">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button class="erp-btn-secondary erp-btn-sm">{{ __('Logout') }}</button>
                </form>
            </div>

            @if (($academicSessions ?? collect())->isNotEmpty())
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-2 md:hidden">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Academic session') }}</span>
                    <x-session-switcher :sessions="$academicSessions" :current="$currentAcademicSession ?? null" />
                </div>
            @endif
        </header>

        <main class="relative z-0 flex-1 p-4 md:p-6">
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 shadow-sm">
                    {{ session('warning') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
                    <ul class="list-disc pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@include('components.modal.global')
</body>
</html>
