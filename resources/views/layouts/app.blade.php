<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-base" content="{{ rtrim(url('/'), '/') }}">
    <meta name="theme-color" content="#0b3d2e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('manifest') }}">
    <title>@yield('title', 'Dashboard') — {{ $schoolName ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="erp-shell" data-app-shell>
    <div class="erp-sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>

    <aside class="erp-sidebar" data-sidebar>
        <div class="flex items-center gap-3 border-b border-white/10 px-3 py-4">
            @if (! empty($schoolLogo))
                <img src="{{ $schoolLogo }}" alt="Logo" class="h-10 w-10 rounded-xl object-cover ring-1 ring-white/20">
            @else
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-sky-600 text-sm font-bold shadow-lg shadow-emerald-900/30">SPS</div>
            @endif
            <div class="sidebar-brand-text min-w-0 flex-1">
                <div class="truncate font-[family-name:var(--font-display)] text-sm leading-tight">{{ $schoolName ?? 'School ERP' }}</div>
                <div class="text-[11px] uppercase tracking-[0.14em] text-slate-400">School ERP</div>
            </div>
            <button type="button" class="erp-btn erp-btn-ghost erp-btn-sm border-white/20 text-slate-200 lg:hidden" data-mobile-sidebar-close aria-label="Close menu">✕</button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-4">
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

        <div class="border-t border-white/10 px-3 py-3 text-xs text-slate-400">
            <div class="sidebar-footer-text">WhatsApp Bridge ·
                @if (($whatsappBridgeStatus ?? 'NOT LINKED') === 'LIVE')
                    <span class="text-emerald-300">LIVE</span>
                @else
                    <span class="text-rose-300">NOT LINKED</span>
                @endif
            </div>
            <button type="button" class="erp-btn erp-btn-ghost erp-btn-sm mt-2 hidden w-full border-white/20 text-slate-200 lg:inline-flex" data-sidebar-toggle>
                <span data-sidebar-toggle-label>Collapse</span>
            </button>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="erp-topbar">
            <div class="erp-topbar-row">
                <button type="button" class="erp-btn-secondary erp-btn-sm shrink-0 lg:hidden" data-mobile-sidebar aria-label="Open menu">Menu</button>
                <button type="button" class="erp-btn-secondary erp-btn-sm hidden shrink-0 lg:inline-flex" data-sidebar-toggle title="Collapse sidebar">☰</button>

                <div class="erp-topbar-search">
                    <input data-global-search type="search" class="erp-input" placeholder="Search… Ctrl+/">
                    <div data-search-results class="absolute left-0 right-0 z-30 mt-1 hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"></div>
                </div>

                <div class="erp-topbar-extras">
                    @if (($academicSessions ?? collect())->isNotEmpty())
                        <form method="POST" action="{{ route('session.switch') }}" class="shrink-0">
                            @csrf
                            <select name="academic_session_id" class="erp-input max-w-[11rem] py-2" onchange="this.form.submit()">
                                @foreach ($academicSessions as $session)
                                    <option value="{{ $session->id }}" @selected(optional($currentAcademicSession)->id === $session->id)>
                                        {{ $session->name }}{{ $session->is_current ? ' ★' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <div data-live-clock class="hidden text-right text-xs text-slate-600 xl:block">
                        <div data-clock-date class="font-semibold">{{ now('Asia/Kolkata')->format('D, d-m-Y') }}</div>
                        <div data-clock-time>{{ now('Asia/Kolkata')->format('h:i:s a') }}</div>
                    </div>

                    <span class="hidden rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold tracking-wide text-emerald-700 shadow-sm md:inline">LIVE</span>
                </div>

                <a href="{{ route('notifications.index') }}" class="relative shrink-0 rounded-full border border-slate-200 bg-white p-2 text-slate-600 shadow-sm" title="Notifications">
                    🔔
                    @if (($unreadNotificationCount ?? 0) > 0)
                        <span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 text-[10px] text-white">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                    @endif
                </a>

                <div class="erp-topbar-user items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 shadow-sm">
                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-emerald-700 to-sky-700 text-xs font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="leading-tight">
                        <div class="max-w-[7rem] truncate text-xs font-semibold">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] uppercase tracking-wide text-slate-500">{{ auth()->user()->role?->name }}</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button class="erp-btn-secondary erp-btn-sm">Logout</button>
                </form>
            </div>

            @if (($academicSessions ?? collect())->isNotEmpty())
                <div class="border-t border-slate-100 px-3 py-2 md:hidden">
                    <form method="POST" action="{{ route('session.switch') }}">
                        @csrf
                        <select name="academic_session_id" class="erp-input py-2 text-sm" onchange="this.form.submit()" aria-label="Academic session">
                            @foreach ($academicSessions as $session)
                                <option value="{{ $session->id }}" @selected(optional($currentAcademicSession)->id === $session->id)>
                                    Session {{ $session->name }}{{ $session->is_current ? ' - current' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @endif
        </header>

        <main class="relative z-0 flex-1 p-4 md:p-6">
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                    {{ session('success') }}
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
