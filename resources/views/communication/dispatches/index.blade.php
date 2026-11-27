@extends('layouts.app')

@section('title', 'Message dispatches')

@section('content')
    <x-page-hero title="Message dispatches" subtitle="SMS · email · WhatsApp · in-app log" />

    <form method="GET" class="erp-card mb-4 flex flex-wrap gap-3 p-4">
        <select name="status" class="erp-input">
            <option value="">All statuses</option>
            @foreach (['pending', 'queued', 'sent', 'failed'] as $opt)
                <option value="{{ $opt }}" @selected($status === $opt)>{{ ucfirst($opt) }}</option>
            @endforeach
        </select>
        <button class="erp-btn-secondary erp-btn-sm">Filter</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">When</th>
                    <th class="px-4 py-3">Event</th>
                    <th class="px-4 py-3">Channel</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Address</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($dispatches as $dispatch)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $dispatch->created_at?->format('d-m-Y H:i') }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $dispatch->event_key }}</td>
                        <td class="px-4 py-3">{{ $dispatch->channel }}</td>
                        <td class="px-4 py-3">
                            <span class="@class(['font-semibold text-rose-600' => $dispatch->status === 'failed'])">{{ $dispatch->status }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $dispatch->recipient_address ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('communication.dispatches.show', $dispatch) }}" class="erp-btn-secondary erp-btn-sm">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No dispatches yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $dispatches->links() }}</div>
@endsection