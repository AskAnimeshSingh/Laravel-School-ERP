@extends('layouts.app')

@section('title', 'Request Refund')

@section('content')
    <x-page-hero title="Request refund" subtitle="Linked to an posted fee payment">
        <x-slot:actions>
            <a href="{{ route('accounts.refunds.index') }}" class="erp-btn-secondary erp-btn-sm">All refunds</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card mb-4 p-4">
        <form method="GET" class="flex gap-2">
            <input name="admission_no" value="{{ $admission }}" class="erp-input max-w-xs" placeholder="Admission number" required>
            <button class="erp-btn-secondary erp-btn-sm">Find payments</button>
        </form>
    </div>

    <div class="erp-card max-w-xl p-5">
        <form method="POST" action="{{ route('accounts.refunds.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">Payment</label>
                <select name="fee_payment_id" class="erp-input" required>
                    @if ($payment)
                        <option value="{{ $payment->id }}" selected>Payment #{{ $payment->id }} · {{ \App\Support\Money::format($payment->amount) }}</option>
                    @endif
                    @foreach ($payments as $p)
                        <option value="{{ $p->id }}" @selected(old('fee_payment_id') == $p->id)>#{{ $p->id }} · {{ $p->paid_on?->format('d-m-Y') }} · {{ \App\Support\Money::format($p->amount) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Type</label>
                <select name="type" class="erp-input">
                    @foreach (['excess', 'duplicate', 'admission_cancel', 'withdrawal', 'other'] as $t)
                        <option value="{{ $t }}" @selected(old('type') === $t)>{{ str_replace('_', ' ', $t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Amount (₹)</label>
                <input name="amount" type="number" step="0.01" class="erp-input" value="{{ old('amount', $payment?->amount) }}" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Reason</label>
                <textarea name="reason" class="erp-input" rows="3" required>{{ old('reason') }}</textarea>
            </div>
            <button class="erp-btn-primary">Submit</button>
        </form>
    </div>
@endsection