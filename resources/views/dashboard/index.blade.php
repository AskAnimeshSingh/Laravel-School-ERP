@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-hero title="Dashboard" :subtitle="'Role-aware overview · '.auth()->user()->role?->name">
        <x-slot:actions>
            @canany(['admissions.create', 'students.create'])
                <a href="{{ route('enquiries.create') }}" class="erp-btn-accent erp-btn-sm">{{ __('+ Enquiry') }}</a>
            @endcanany
            @can('attendance.mark')
                <a href="{{ route('attendance.index') }}" class="erp-btn-success erp-btn-sm">{{ __('Mark Attendance') }}</a>
            @endcan
            @can('students.view')
                <a href="{{ route('students.index') }}" class="erp-btn-secondary erp-btn-sm">{{ __('Students') }}</a>
            @endcan
            @can('fees.ledger.view')
                <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">{{ __('Fees') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-hero>

    @if (auth()->user()->hasRole('teacher'))
        <div id="pwa-install-banner" class="erp-card mb-4 hidden flex-wrap items-center justify-between gap-3 border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <span>Install MAPMV School ERP on your device for quicker access.</span>
            <button type="button" id="pwa-install-btn" class="erp-btn-primary erp-btn-sm hidden">Install app</button>
            <button type="button" id="pwa-install-dismiss" class="erp-btn-ghost erp-btn-sm text-emerald-800">Dismiss</button>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-5">
        @foreach ($widgets->whereIn('key', ['kpi.students', 'kpi.staff', 'kpi.tasks', 'kpi.collection_today', 'kpi.dues']) as $widget)
            @php
                [$tone, $icon] = [
                    'kpi.students' => ['#0a6b45', 'users'],
                    'kpi.staff' => ['#2b6ca3', 'briefcase'],
                    'kpi.tasks' => ['#7a4fb5', 'check'],
                    'kpi.collection_today' => ['#b98209', 'rupee'],
                    'kpi.dues' => ['#c4502b', 'wallet'],
                ][$widget->key] ?? ['#0a6b45', 'circle'];
            @endphp
            <div class="erp-kpi animate-pulse" style="--kpi-tone: {{ $tone }}" data-widget-key="{{ $widget->key }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $widget->name }}</div>
                    <span class="erp-kpi-icon"><x-icon :name="$icon" class="h-5 w-5" /></span>
                </div>
                <div data-widget-value class="mt-1 font-[family-name:var(--font-display)] text-2xl font-bold text-brand sm:text-3xl">—</div>
                <div data-widget-meta class="mt-1 text-xs text-slate-500">Loading…</div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="erp-card p-4 xl:col-span-1" data-widget-key="fees.collection_modes">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="erp-card-title">Fees Collection Overview</h2>
                <a href="{{ route('reports.index') }}" class="text-xs font-bold text-brand underline">Collection Report</a>
            </div>
            <div class="text-sm text-slate-500">Total Collection today</div>
            <div class="mt-1 font-[family-name:var(--font-display)] text-3xl font-bold text-brand" data-widget-value>₹0.00</div>
            <div class="mt-4 space-y-2" data-fee-modes></div>
        </div>

        <div class="erp-card p-4" data-widget-key="attendance.students_today">
            <h2 class="erp-card-title">Student Attendance</h2>
            <div class="mt-4 grid grid-cols-4 gap-2 text-center text-sm">
                <div class="rounded-xl bg-emerald-50 py-4"><div class="text-2xl font-bold text-emerald-600" data-att-present>0</div><div class="text-xs text-slate-500">Present</div></div>
                <div class="rounded-xl bg-rose-50 py-4"><div class="text-2xl font-bold text-rose-600" data-att-absent>0</div><div class="text-xs text-slate-500">Absent</div></div>
                <div class="rounded-xl bg-amber-50 py-4"><div class="text-2xl font-bold text-amber-600" data-att-late>0</div><div class="text-xs text-slate-500">Late</div></div>
                <div class="rounded-xl bg-slate-100 py-4"><div class="text-2xl font-bold text-slate-700" data-att-unmarked>0</div><div class="text-xs text-slate-500">Unmarked</div></div>
            </div>
        </div>

        <div class="erp-card p-4">
            <h2 class="erp-card-title mb-3">Recent Activity</h2>
            <div class="max-h-72 space-y-3 overflow-y-auto">
                @forelse ($activity as $event)
                    <div class="relative border-l-2 border-gold-soft pb-1 pl-4 text-sm before:absolute before:-left-[5px] before:top-1.5 before:h-2 before:w-2 before:rounded-full before:bg-gold">
                        <div class="font-medium text-slate-800">{{ $event->module }} · {{ $event->action }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $event->user?->name ?? 'System' }} · {{ $event->created_at?->timezone('Asia/Kolkata')->format('d-m-Y h:i a') }}
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No activity yet. Login events will appear here.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 erp-card p-4">
        <h2 class="erp-card-title">Custom alerts</h2>
        <p class="mt-1 text-sm text-slate-500">Alert rules engine lands with communications phase. Phase 0 shows the dashboard shell, RBAC sidebar, live clock, and global confirm modal.</p>
    </div>
@endsection
