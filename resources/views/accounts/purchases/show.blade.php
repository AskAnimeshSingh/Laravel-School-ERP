@extends('layouts.app')

@section('title', $purchase->title)

@section('content')
    <x-page-hero :title="$purchase->title" :subtitle="'Status: '.$purchase->status">
        <x-slot:actions>
            <a href="{{ route('accounts.purchases.index') }}" class="erp-btn-secondary erp-btn-sm">All purchases</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="erp-card p-5 text-sm space-y-2">
            <div>{{ \App\Support\Money::format($purchase->estimated_amount) }} estimated</div>
            @if ($purchase->po_number)
                <div class="font-mono">PO: {{ $purchase->po_number }}</div>
            @endif
            @if ($purchase->approvalRequest)
                <a href="{{ route('approvals.show', $purchase->approvalRequest) }}" class="text-sky-600">{{ $purchase->approvalRequest->reference() }}</a>
            @endif
        </div>

        <div class="erp-card p-5">
            <h3 class="font-semibold">Quotations</h3>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($purchase->quotations as $quote)
                    <li>{{ $quote->vendor_name ?? $quote->vendor?->name }} · {{ \App\Support\Money::format($quote->amount) }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    @if ($canSubmit)
        <form method="POST" action="{{ route('accounts.purchases.submit', $purchase) }}" class="mt-4">
            @csrf
            <button class="erp-btn-primary">Submit for approval</button>
        </form>
    @endif

    @if ($canExecute)
        <form method="POST" action="{{ route('accounts.purchases.execute', $purchase) }}" class="erp-card mt-4 max-w-md p-5 space-y-3">
            @csrf
            <p class="text-sm text-slate-600">Issue purchase order after management approval.</p>
            <button class="erp-btn-primary">Execute · generate PO</button>
        </form>
    @endif
@endsection