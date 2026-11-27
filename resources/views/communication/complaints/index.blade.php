@extends('layouts.app')

@section('title', 'Complaints')

@section('content')
    <x-page-hero title="Complaints" subtitle="CMP/YYYY/##### tickets">
        <x-slot:actions>
            <a href="{{ route('communication.complaints.create') }}" class="erp-btn-primary erp-btn-sm">Raise complaint</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Ticket</th>
                    <th class="px-4 py-3">Subject</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Raised</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($complaints as $complaint)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $complaint->ticket_no }}</td>
                        <td class="px-4 py-3">{{ $complaint->subject }}</td>
                        <td class="px-4 py-3">{{ str_replace('_', ' ', $complaint->status) }}</td>
                        <td class="px-4 py-3">{{ $complaint->created_at?->format('d-m-Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('communication.complaints.show', $complaint) }}" class="erp-btn-secondary erp-btn-sm">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No complaints yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection