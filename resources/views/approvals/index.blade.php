@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
    <x-page-hero :title="$history ? 'Approval history' : 'Approvals inbox'" subtitle="Fees · refunds · purchases · salary · leave · appointments">
        <x-slot:actions>
            <a href="{{ route('approvals.index', $history ? [] : ['view' => 'history']) }}" class="erp-btn-secondary erp-btn-sm">{{ $history ? 'Open requests' : 'History' }}</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Ref', 'Title', 'Type', 'Amount', 'Status', 'Requested by', '']">
        @forelse ($requests as $item)
            <tr>
                <td class="font-mono text-xs font-semibold">{{ $item->reference() }}</td>
                <td>{{ $item->title }}</td>
                <td class="text-xs">{{ str_replace('_', ' ', $item->type) }}</td>
                <td>{{ $item->amount ? \App\Support\Money::format($item->amount) : '—' }}</td>
                <td><x-status-pill :status="$item->status" /></td>
                <td class="text-sm text-slate-600">{{ $item->creator?->name }}</td>
                <td class="text-right">
                    <a href="{{ route('approvals.show', $item) }}" class="erp-btn-secondary erp-btn-sm">Review</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">{{ $history ? 'Nothing has been decided yet.' : 'No pending approvals.' }}</td></tr>
        @endforelse
        <x-slot:footer>{{ $requests->links() }}</x-slot:footer>
    </x-data-table>
@endsection
