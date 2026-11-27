@extends('layouts.app')

@section('title', 'Collect Fees')

@section('content')
    <x-page-hero title="Collect fees" subtitle="Allocate payment to oldest open invoices automatically">
        <x-slot:actions>
            <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">Fee hub</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card mb-4 p-4">
        <form method="GET" class="flex flex-wrap gap-2">
            <input name="admission_no" value="{{ $admission }}" class="erp-input max-w-xs" placeholder="Admission number">
            <button class="erp-btn-secondary erp-btn-sm">Look up</button>
        </form>
        @if ($admission && ! $student)
            <p class="mt-2 text-sm text-rose-600">No student found for admission {{ $admission }}.</p>
        @elseif ($student)
            <p class="mt-2 text-sm text-slate-600">
                {{ $student->fullName() }} · {{ $student->schoolClass?->name }} {{ $student->section?->name }}
                @if ($account)
                    · Outstanding <strong>{{ \App\Support\Money::format($outstanding) }}</strong>
                    <a href="{{ route('fees.ledger.show', $student) }}" class="ml-2 text-emerald-700 underline">Ledger</a>
                @else
                    · <span class="text-amber-700">No fee account for this session.</span>
                @endif
            </p>
        @endif
    </div>

    <div class="erp-card p-5">
        <form method="POST" action="{{ route('fees.collect.store') }}" id="fee-collect-form" class="grid max-w-2xl gap-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">Fee account</label>
                <select name="student_fee_account_id" class="erp-input" required>
                    <option value="">Select account</option>
                    @foreach ($accounts as $row)
                        <option value="{{ $row->id }}" @selected(old('student_fee_account_id', $account?->id) == $row->id)>
                            {{ $row->student?->admission_no }} — {{ $row->student?->fullName() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Amount (₹)</label>
                    <input name="amount" type="number" step="0.01" min="0.01" class="erp-input" value="{{ old('amount') }}" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Mode</label>
                    <select name="mode" id="payment-mode" class="erp-input" required>
                        @foreach (['cash' => 'Cash', 'upi' => 'UPI', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('mode') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Paid on</label>
                <input name="paid_on" type="text" class="erp-input js-datepicker" value="{{ old('paid_on', $paidOn) }}" autocomplete="off" required>
            </div>
            <div id="field-upi" class="hidden">
                <label class="mb-1 block text-sm font-medium">UPI reference</label>
                <input name="reference_no" class="erp-input" value="{{ old('reference_no') }}">
            </div>
            <div id="field-cheque" class="hidden">
                <label class="mb-1 block text-sm font-medium">Cheque number</label>
                <input name="cheque_no" class="erp-input" value="{{ old('cheque_no') }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Notes</label>
                <textarea name="notes" class="erp-input" rows="2">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="erp-btn-primary w-fit" data-confirm-archive data-confirm-title="Post fee payment?" data-confirm-body="Amount will be allocated to open invoices and a receipt will be generated.">Confirm & record payment</button>
        </form>
    </div>

    <script>
        (function () {
            const mode = document.getElementById('payment-mode');
            const upi = document.getElementById('field-upi');
            const cheque = document.getElementById('field-cheque');
            function sync() {
                const v = mode.value;
                upi.classList.toggle('hidden', v !== 'upi');
                cheque.classList.toggle('hidden', v !== 'cheque');
            }
            mode.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection