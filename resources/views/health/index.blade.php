@extends('layouts.app')

@section('title', 'Health monitor')

@section('content')
    <x-page-hero title="System health" subtitle="Infrastructure and bug reports" />

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="erp-card p-4">
            <div class="text-xs font-semibold uppercase text-slate-500">Database</div>
            <div class="mt-2 text-lg font-bold {{ $dbOk ? 'text-emerald-700' : 'text-rose-700' }}">{{ $dbOk ? 'OK' : 'Error' }}</div>
        </div>
        <div class="erp-card p-4">
            <div class="text-xs font-semibold uppercase text-slate-500">Cache</div>
            <div class="mt-2 text-lg font-bold {{ $cacheOk ? 'text-emerald-700' : 'text-rose-700' }}">{{ $cacheOk ? 'OK' : 'Error' }}</div>
        </div>
        <div class="erp-card p-4">
            <div class="text-xs font-semibold uppercase text-slate-500">Queue jobs</div>
            <div class="mt-2 text-lg font-bold">{{ $queueCount ?? 'N/A' }}</div>
        </div>
        <div class="erp-card p-4">
            <div class="text-xs font-semibold uppercase text-slate-500">WhatsApp</div>
            <div class="mt-2 text-lg font-bold">{{ $whatsappStatus }}</div>
        </div>
    </div>

    <p class="mt-4 text-sm text-slate-600">Failed dispatches (7d): <strong>{{ $failedDispatches }}</strong>
        @if ($diskFree)
            · Disk free: <strong>{{ number_format($diskFree / 1024 / 1024 / 1024, 1) }} GB</strong>
        @endif
    </p>

  @if ($canViewHealth)
    <div class="erp-card mt-6 p-6">
        <h2 class="font-semibold">Recent bug reports</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse ($bugReports as $bug)
                <li class="flex justify-between border-b border-slate-100 py-2">
                    <span>{{ $bug->title }} <span class="text-slate-400">— {{ $bug->reporter?->name }}</span></span>
                    <span class="text-xs uppercase">{{ $bug->status }}</span>
                </li>
            @empty
                <li class="text-slate-500">No bug reports yet.</li>
            @endforelse
        </ul>
    </div>
  @endif

    <div class="erp-card mt-6 max-w-xl space-y-4 p-6">
        <h2 class="font-semibold">Report a bug</h2>
        <form method="POST" action="{{ route('health.bugs.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-3">
                <input type="text" name="title" class="erp-input" placeholder="Short title" required>
                <textarea name="steps" class="erp-input" rows="3" placeholder="Steps to reproduce"></textarea>
                <select name="severity" class="erp-input">
                    <option value="normal">Normal</option>
                    <option value="low">Low</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
                <input type="file" name="screenshot" accept="image/*" class="erp-input">
                <button class="erp-btn-primary erp-btn-sm">Submit report</button>
            </div>
        </form>
    </div>
@endsection