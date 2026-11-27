@extends('layouts.app')

@section('title', 'Fee Waivers')

@section('content')
    <x-page-hero title="Fee waivers" subtitle="Original amounts preserved until approval executes">
        <x-slot:actions>
            <a href="{{ route('fees.waivers.create') }}" class="erp-btn-accent erp-btn-sm">+ Request waiver</a>
            <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">Fee hub</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Student', 'Amount', 'Type', 'Status', 'Approval', 'Actions']">
        @forelse ($waivers as $waiver)
            <tr>
                <td>
                    <div class="font-semibold">{{ $waiver->student?->fullName() }}</div>
                    <div class="font-mono text-xs text-slate-500">{{ $waiver->student?->admission_no }}</div>
                </td>
                <td>{{ \App\Support\Money::format($waiver->amount) }}</td>
                <td>{{ ucfirst($waiver->type) }}</td>
                <td><x-status-pill :status="$waiver->status" /></td>
                <td class="text-xs">
                    @if ($approval = $waiver->approvalRequest)
                        {{ $approval->reference() }} · {{ str_replace('_', ' ', $approval->status) }}
                    @else
                        —
                    @endif
                </td>
                <td class="space-y-1 text-right text-xs">
                    @if ($approval = $waiver->approvalRequest)
                        @if ($approval->status === 'pending_verify' && (auth()->user()->hasPermission('fees.waiver.verify') || auth()->user()->isManagement()))
                            <form method="POST" action="{{ route('fees.waivers.verify', $approval) }}" class="inline">@csrf<button class="erp-btn-secondary erp-btn-sm">Verify</button></form>
                        @endif
                        @if ($approval->status === 'pending_recommend' && (auth()->user()->hasPermission('fees.waiver.recommend') || auth()->user()->isManagement()))
                            <form method="POST" action="{{ route('fees.waivers.recommend', $approval) }}" class="inline">@csrf<button class="erp-btn-secondary erp-btn-sm">Recommend</button></form>
                        @endif
                        @if ($approval->status === 'pending_approval' && (auth()->user()->hasPermission('fees.waiver.approve') || auth()->user()->isManagement()))
                            <form method="POST" action="{{ route('fees.waivers.approve', $approval) }}" class="inline">@csrf<button class="erp-btn-primary erp-btn-sm">Approve</button></form>
                        @endif
                        @if ($approval->isOpen() && (auth()->user()->hasPermission('fees.waiver.approve') || auth()->user()->hasPermission('fees.waiver.verify') || auth()->user()->isManagement()))
                            <form method="POST" action="{{ route('fees.waivers.reject', $approval) }}" class="inline">@csrf<button class="erp-btn-danger erp-btn-sm">Reject</button></form>
                        @endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No waiver requests yet.</td></tr>
        @endforelse
        <x-slot:footer>{{ $waivers->links() }}</x-slot:footer>
    </x-data-table>
@endsection