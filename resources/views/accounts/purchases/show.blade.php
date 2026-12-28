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
                    <li>{{ $quote->vendor_name ?? $quote->vendor?->name }} · {{ \App\Support\Money::format($quote->amount) }}
                        @if ($quote->quote_path)· <a class="underline" href="{{ asset($quote->quote_path) }}" target="_blank" rel="noopener">file</a>@endif
                    </li>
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

    @if ($purchase->status === 'executed')
        <div class="erp-card mt-4 max-w-md p-5 text-sm">
            @if ($purchase->received_at)
                <p>Goods received on {{ \Illuminate\Support\Carbon::parse($purchase->received_at)->format('d-m-Y') }} — {{ $purchase->receipt_notes }}</p>
                @if (auth()->user()->hasPermission('accounts.expense.manage'))
                    <a class="erp-btn-primary erp-btn-sm mt-3" href="{{ route('accounts.expenses.create', ['purchase_id' => $purchase->id]) }}">Record payment as expense</a>
                @endif
            @else
                <form method="POST" action="{{ route('accounts.purchases.receive', $purchase) }}" class="space-y-2">
                    @csrf
                    <label class="block">What was received?<textarea name="receipt_notes" class="erp-input mt-1" rows="2" required></textarea></label>
                    <button class="erp-btn-primary erp-btn-sm">Record goods received</button>
                </form>
            @endif
        </div>
    @endif

    @if ($canExecute)
        <form method="POST" action="{{ route('accounts.purchases.execute', $purchase) }}" class="erp-card mt-4 max-w-md p-5 space-y-3">
            @csrf
            <p class="text-sm text-slate-600">Issue purchase order after management approval.</p>
            @if ($purchase->quotations->isNotEmpty())
                <select name="selected_quotation_id" class="erp-input" aria-label="Chosen quotation">
                    @foreach ($purchase->quotations as $quote)
                        <option value="{{ $quote->id }}">{{ $quote->vendor_name ?? $quote->vendor?->name }} · {{ \App\Support\Money::format($quote->amount) }}</option>
                    @endforeach
                </select>
            @endif
            <button class="erp-btn-primary">Execute · generate PO</button>
        </form>
    @endif
@endsection