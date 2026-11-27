@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-hero title="Dashboard" :subtitle="'Role-aware overview · '.auth()->user()->role?->name">
        <x-slot:actions>
            <a href="{{ route('enquiries.create') }}" class="erp-btn-accent erp-btn-sm">+ Inquiry</a>
            <a href="{{ route('attendance.index') }}" class="erp-btn-success erp-btn-sm">Mark Attendance</a>
            <a href="{{ route('students.index') }}" class="erp-btn-secondary erp-btn-sm">Students</a>
            <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">Fees</a>
            <button type="button" class="erp-btn-danger erp-btn-sm" data-confirm-archive data-confirm-title="Archive demo record?" data-confirm-body="Normal users cannot permanently delete. This only demonstrates the global confirm modal.">Delete alert</button>
        </x-slot:actions>
    </x-page-hero>

    @if (auth()->user()->hasRole('teacher'))
        <div id="pwa-install-banner" class="erp-card mb-4 hidden flex-wrap items-center justify-between gap-3 border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <span>Install MAPMV School ERP on your device for quicker access.</span>
            <button type="button" id="pwa-install-btn" class="erp-btn-primary erp-btn-sm hidden">Install app</button>
            <button type="button" id="pwa-install-dismiss" class="erp-btn-ghost erp-btn-sm text-emerald-800">Dismiss</button>
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @foreach ($widgets->whereIn('key', ['kpi.students', 'kpi.staff', 'kpi.tasks', 'kpi.collection_today', 'kpi.dues']) as $widget)
            @php
                $tones = [
                    'kpi.students' => 'border-l-4 border-l-sky-500',
                    'kpi.staff' => 'border-l-4 border-l-emerald-500',
                    'kpi.tasks' => 'border-l-4 border-l-violet-500',
                    'kpi.collection_today' => 'border-l-4 border-l-amber-500',
                    'kpi.dues' => 'border-l-4 border-l-rose-500',
                ];
            @endphp
            <div class="erp-kpi animate-pulse {{ $tones[$widget->key] ?? '' }}" data-widget-key="{{ $widget->key }}">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $widget->name }}</div>
                <div data-widget-value class="mt-2 text-2xl font-bold text-slate-900">—</div>
                <div data-widget-meta class="mt-1 text-xs text-slate-500">Loading…</div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="erp-card p-4 xl:col-span-1" data-widget-key="fees.collection_modes">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold">Fees Collection Overview</h2>
                <a href="{{ route('reports.index') }}" class="text-xs text-sky-700">Collection Report</a>
            </div>
            <div class="text-sm text-slate-500">Total Collection today</div>
            <div class="mt-1 text-xl font-bold" data-widget-value>₹0.00</div>
            <div class="mt-4 space-y-2" data-fee-modes></div>
        </div>

        <div class="erp-card p-4" data-widget-key="attendance.students_today">
            <h2 class="font-semibold">Student Attendance</h2>
            <div class="mt-4 grid grid-cols-4 gap-2 text-center text-sm">
                <div><div class="text-lg font-bold text-emerald-600" data-att-present>0</div><div class="text-xs text-slate-500">Present</div></div>
                <div><div class="text-lg font-bold text-rose-600" data-att-absent>0</div><div class="text-xs text-slate-500">Absent</div></div>
                <div><div class="text-lg font-bold text-amber-600" data-att-late>0</div><div class="text-xs text-slate-500">Late</div></div>
                <div><div class="text-lg font-bold text-slate-700" data-att-unmarked>0</div><div class="text-xs text-slate-500">Unmarked</div></div>
            </div>
        </div>

        <div class="erp-card p-4">
            <h2 class="mb-3 font-semibold">Recent Activity</h2>
            <div class="max-h-72 space-y-3 overflow-y-auto">
                @forelse ($activity as $event)
                    <div class="border-b border-slate-100 pb-2 text-sm">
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
        <h2 class="font-semibold">Custom alerts</h2>
        <p class="mt-1 text-sm text-slate-500">Alert rules engine lands with communications phase. Phase 0 shows the dashboard shell, RBAC sidebar, live clock, and global confirm modal.</p>
    </div>
@endsection
