@extends('layouts.app')

@section('title', 'Dispatch detail')

@section('content')
    <x-page-hero title="Dispatch #{{ $dispatch->id }}" :subtitle="$dispatch->event_key.' · '.$dispatch->channel" />

    <div class="erp-card max-w-3xl space-y-3 p-6 text-sm">
        <div><span class="text-slate-500">Status:</span> <strong>{{ $dispatch->status }}</strong></div>
        <div><span class="text-slate-500">Recipient:</span> {{ $dispatch->recipient_address ?? '—' }}</div>
        <div><span class="text-slate-500">Provider:</span> {{ $dispatch->provider ?? '—' }}</div>
        @if ($dispatch->error_message)
            <div class="rounded-lg bg-rose-50 p-3 text-rose-800">{{ $dispatch->error_message }}</div>
        @endif
        <div><span class="text-slate-500">Subject:</span> {{ $dispatch->subject ?? '—' }}</div>
        <pre class="whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-slate-800">{{ $dispatch->body }}</pre>

        @can('communication.dispatch.retry')
            @if ($dispatch->status === 'failed')
                <form method="POST" action="{{ route('communication.dispatches.retry', $dispatch) }}">
                    @csrf
                    <button class="erp-btn-primary erp-btn-sm">Retry delivery</button>
                </form>
            @endif
        @endcan
    </div>
@endsection