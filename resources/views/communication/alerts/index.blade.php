@extends('layouts.app')

@section('title', 'Alert rules')

@section('content')
    <x-page-hero title="Alert rules" subtitle="Threshold-based monitoring stubs" />

    <div class="space-y-3">
        @foreach ($rules as $rule)
            <div class="erp-card flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <div class="font-semibold text-slate-900">{{ $rule->name }}</div>
                    <div class="text-xs text-slate-500 font-mono">{{ $rule->event_key }} · {{ $rule->severity }}</div>
                </div>
                <form method="POST" action="{{ route('communication.alerts.toggle', $rule) }}">
                    @csrf
                    <button class="erp-btn-secondary erp-btn-sm">
                        {{ $rule->is_active ? 'Disable' : 'Enable' }}
                    </button>
                </form>
            </div>
        @endforeach
    </div>
@endsection