@extends('layouts.app')

@section('title', 'WhatsApp bridge')

@section('content')
    <x-page-hero title="WhatsApp bridge" subtitle="Local bridge status (no live API in Phase 7)" />

    <div class="erp-card max-w-xl space-y-3 p-6 text-sm">
        <p>Status:
            @if ($status === 'LIVE')
                <span class="font-semibold text-emerald-700">LIVE</span>
            @else
                <span class="font-semibold text-rose-600">NOT LINKED</span>
            @endif
        </p>
        <p>Enabled in settings: <strong>{{ $enabled ? 'Yes' : 'No' }}</strong></p>
        <p>Bridge URL: <code class="text-xs">{{ $bridgeUrl ?: '—' }}</code></p>
        <a href="{{ route('communication.index') }}" class="erp-btn-secondary erp-btn-sm inline-block">Back to hub</a>
    </div>
@endsection