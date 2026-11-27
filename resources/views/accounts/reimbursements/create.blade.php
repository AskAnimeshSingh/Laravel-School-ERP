@extends('layouts.app')

@section('title', 'Reimbursement Claim')

@section('content')
    <x-page-hero title="New reimbursement" subtitle="Bill optional · duplicate bill numbers blocked">
        <x-slot:actions>
            <a href="{{ route('accounts.reimbursements.index') }}" class="erp-btn-secondary erp-btn-sm">All claims</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card max-w-xl p-5">
        <form method="POST" action="{{ route('accounts.reimbursements.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">Title</label>
                <input name="title" class="erp-input" value="{{ old('title') }}" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Amount (₹)</label>
                <input name="amount" type="number" step="0.01" class="erp-input" value="{{ old('amount') }}" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Expense date</label>
                <input name="expense_date" type="date" class="erp-input js-datepicker" value="{{ old('expense_date', now()->toDateString()) }}" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Bill no</label>
                <input name="bill_no" class="erp-input" value="{{ old('bill_no') }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Bill scan (PDF/image)</label>
                <input name="bill" type="file" class="erp-input" accept=".pdf,image/*">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Notes</label>
                <textarea name="notes" class="erp-input" rows="2">{{ old('notes') }}</textarea>
            </div>
            <button class="erp-btn-primary">Submit claim</button>
        </form>
    </div>
@endsection