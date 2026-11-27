@extends('layouts.app')

@section('title', 'Record Expense')

@section('content')
    <x-page-hero title="Record expense" subtitle="Management approval required">
        <x-slot:actions>
            <a href="{{ route('accounts.expenses.index') }}" class="erp-btn-secondary erp-btn-sm">All expenses</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card max-w-xl p-5">
        <form method="POST" action="{{ route('accounts.expenses.store') }}" class="space-y-4">
            @csrf
            <input name="title" class="erp-input" placeholder="Title" value="{{ old('title') }}" required>
            <input name="amount" type="number" step="0.01" class="erp-input" value="{{ old('amount') }}" required>
            <input name="expense_date" type="date" class="erp-input js-datepicker" value="{{ old('expense_date', now()->toDateString()) }}" required>
            <select name="vendor_id" class="erp-input">
                <option value="">Vendor (optional)</option>
                @foreach ($vendors as $vendor)
                    <option value="{{ $vendor->id }}" @selected(old('vendor_id') == $vendor->id)>{{ $vendor->name }}</option>
                @endforeach
            </select>
            <select name="purchase_request_id" class="erp-input">
                <option value="">Link to PO (optional)</option>
                @foreach ($purchases as $purchase)
                    <option value="{{ $purchase->id }}" @selected($purchaseId === $purchase->id)>{{ $purchase->po_number }} · {{ $purchase->title }}</option>
                @endforeach
            </select>
            <textarea name="notes" class="erp-input" rows="2">{{ old('notes') }}</textarea>
            <button class="erp-btn-primary">Submit</button>
        </form>
    </div>
@endsection