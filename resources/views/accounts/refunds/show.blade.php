@extends('layouts.app')

@section('title', 'Refund #'.$refund->id)

@section('content')
    <x-page-hero title="Refund #{{ $refund->id }}" subtitle="{{ $refund->student?->fullName() }}">
        <x-slot:actions>
            <a href="{{ route('accounts.refunds.index') }}" class="erp-btn-secondary erp-btn-sm">Back</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="erp-card p-5 space-y-2 text-sm">
            <div><span class="text-slate-500">Amount</span> · <strong>{{ \App\Support\Money::format($refund->amount) }}</strong></div>
            <div><span class="text-slate-500">Status</span> · {{ $refund->status }}</div>
            <div><span class="text-slate-500">Type</span> · {{ $refund->type }}</div>
            <div><span class="text-slate-500">Reason</span> · {{ $refund->reason }}</div>
            @if ($refund->refund_receipt_no)
                <div><span class="text-slate-500">Receipt</span> · <span class="font-mono">{{ $refund->refund_receipt_no }}</span></div>
            @endif
            @if ($refund->approvalRequest)
                <div><a href="{{ route('approvals.show', $refund->approvalRequest) }}" class="text-sky-600 hover:underline">{{ $refund->approvalRequest->reference() }}</a></div>
            @endif
        </div>

        @if ($refund->status === \App\Models\Refund::STATUS_PENDING_EXECUTION && auth()->user()?->hasPermission('fees.refund.execute'))
            <div class="erp-card p-5">
                <h3 class="font-semibold text-slate-900">Execute refund</h3>
                <form method="POST" action="{{ route('accounts.refunds.execute', $refund) }}" class="mt-3 space-y-3">
                    @csrf
                    <input name="reference" class="erp-input" placeholder="Bank / UPI reference" required>
                    <button class="erp-btn-primary">Execute</button>
                </form>
            </div>
        @endif
    </div>
@endsection