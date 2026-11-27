@extends('layouts.app')

@section('title', $complaint->ticket_no)

@section('content')
    <x-page-hero :title="$complaint->ticket_no" :subtitle="$complaint->subject">
        @if ($canManage && $complaint->status !== 'resolved' && $complaint->status !== 'closed')
            <x-slot:actions>
                <form method="POST" action="{{ route('communication.complaints.resolve', $complaint) }}">
                    @csrf
                    <button class="erp-btn-accent erp-btn-sm">Mark resolved</button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <div class="erp-card mb-4 p-5 text-sm">
        <p class="text-slate-600">Status: <strong>{{ str_replace('_', ' ', $complaint->status) }}</strong></p>
        <p class="mt-2 whitespace-pre-wrap text-slate-800">{{ $complaint->body }}</p>
    </div>

    <div class="space-y-3">
        @foreach ($complaint->messages as $message)
            <div @class([
                'erp-card p-4 text-sm',
                'border-l-4 border-amber-400' => $message->is_internal,
            ])>
                <div class="text-xs text-slate-500">{{ $message->user?->name }} · {{ $message->created_at?->format('d-m-Y H:i') }}</div>
                <p class="mt-2 whitespace-pre-wrap">{{ $message->body }}</p>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('communication.complaints.reply', $complaint) }}" class="erp-card mt-4 space-y-3 p-5">
        @csrf
        <textarea name="body" rows="4" class="erp-input w-full" required placeholder="Reply…"></textarea>
        @if ($canManage)
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_internal" value="1"> Internal note
            </label>
        @endif
        <button class="erp-btn-primary erp-btn-sm">Send reply</button>
    </form>
@endsection