@extends('layouts.app')

@section('title', 'Communication')

@section('content')
    <x-page-hero title="Communication Hub" subtitle="Templates · dispatches · notices · complaints · alerts">
        <x-slot:actions>
            <a href="{{ route('notifications.index') }}" class="erp-btn-secondary erp-btn-sm">Inbox</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card mb-4 flex flex-wrap items-center justify-between gap-3 p-4">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">WhatsApp Bridge</div>
            <div class="mt-1 text-lg font-semibold">
                @if ($whatsappStatus === 'LIVE')
                    <span class="text-emerald-700">LIVE</span>
                @else
                    <span class="text-rose-600">NOT LINKED</span>
                @endif
            </div>
        </div>
        <a href="{{ route('communication.whatsapp') }}" class="erp-btn-secondary erp-btn-sm">Bridge status</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @if ($canTemplates)
            <a href="{{ route('communication.templates.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-violet-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Templates</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Notification templates</div>
                <p class="mt-1 text-sm text-slate-500">HI/EN SMS & in-app copy</p>
            </a>
        @endif

        @if ($canDispatches)
            <a href="{{ route('communication.dispatches.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-rose-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Dispatches</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Message log</div>
                <p class="mt-1 text-sm text-slate-500">{{ $failedCount }} failed delivery rows</p>
            </a>
        @endif

        <a href="{{ route('communication.notices.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-sky-200">
            <div class="text-xs font-semibold uppercase tracking-wide text-sky-700">Notices</div>
            <div class="mt-2 text-lg font-semibold text-slate-900">Notice board</div>
            <p class="mt-1 text-sm text-slate-500">{{ $noticeCount }} published</p>
        </a>

        <a href="{{ route('communication.complaints.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-amber-200">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Complaints</div>
            <div class="mt-2 text-lg font-semibold text-slate-900">Help desk</div>
            <p class="mt-1 text-sm text-slate-500">{{ $openComplaints }} open</p>
        </a>

        @if ($canAlerts)
            <a href="{{ route('communication.alerts.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-emerald-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Alerts</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Alert rules</div>
                <p class="mt-1 text-sm text-slate-500">Attendance · dues · bridge</p>
            </a>
        @endif
    </div>
@endsection