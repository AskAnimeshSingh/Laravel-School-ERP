@extends('layouts.app')

@section('title', 'Request Waiver')

@section('content')
    <x-page-hero title="Request fee waiver" subtitle="Routes through verify → recommend → management approve">
        <x-slot:actions>
            <a href="{{ route('fees.waivers.index') }}" class="erp-btn-secondary erp-btn-sm">All waivers</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card mb-4 p-4">
        <form method="GET" class="flex gap-2">
            <input name="admission_no" value="{{ $admission }}" class="erp-input max-w-xs" placeholder="Admission number" required>
            <button class="erp-btn-secondary erp-btn-sm">Find account</button>
        </form>
        @if ($admission && ! $student)
            <p class="mt-2 text-sm text-rose-600">Student not found.</p>
        @elseif ($student && ! $account)
            <p class="mt-2 text-sm text-amber-700">No fee account for this session.</p>
        @elseif ($account)
            <p class="mt-2 text-sm text-slate-600">{{ $student->fullName() }} · {{ $account->invoices->count() }} invoices</p>
        @endif
    </div>

    <div class="erp-card max-w-xl p-5">
        <form method="POST" action="{{ route('fees.waivers.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="student_fee_account_id" value="{{ $account?->id }}">
            <div>
                <label class="mb-1 block text-sm font-medium">Amount (₹)</label>
                <input name="amount" type="number" step="0.01" min="0.01" class="erp-input" value="{{ old('amount') }}" @disabled(! $account) required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Type</label>
                <select name="type" class="erp-input" @disabled(! $account)>
                    <option value="waiver">Waiver</option>
                    <option value="scholarship">Scholarship</option>
                    <option value="concession">Concession</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Invoice (optional)</label>
                <select name="fee_invoice_id" class="erp-input" @disabled(! $account)>
                    <option value="">Auto-allocate oldest dues</option>
                    @foreach ($account?->invoices ?? [] as $invoice)
                        <option value="{{ $invoice->id }}">{{ $invoice->invoice_no }} · {{ \App\Support\Money::format($invoice->outstanding_amount) }} due</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Reason</label>
                <textarea name="reason" class="erp-input" rows="3" required @disabled(! $account)>{{ old('reason') }}</textarea>
            </div>
            <button class="erp-btn-primary" @disabled(! $account)>Submit request</button>
        </form>
    </div>
@endsection