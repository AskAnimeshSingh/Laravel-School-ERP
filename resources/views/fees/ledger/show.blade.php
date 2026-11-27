@extends('layouts.app')

@section('title', 'Fee Ledger — '.$student->fullName())

@section('content')
    <x-page-hero :title="$student->fullName()" subtitle="Admission {{ $student->admission_no }} · {{ $student->schoolClass?->name }} {{ $student->section?->name }}">
        <x-slot:actions>
            @if (auth()->user()->hasPermission('fees.collect') || auth()->user()->isManagement())
                <a href="{{ route('fees.collect.create', ['admission_no' => $student->admission_no]) }}" class="erp-btn-primary erp-btn-sm">Collect</a>
            @endif
            <a href="{{ route('students.show', $student) }}" class="erp-btn-secondary erp-btn-sm">Profile</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            ['Original', $ledger['formatted']['original'], 'from-slate-500 to-slate-700'],
            ['Waived', $ledger['formatted']['waived'], 'from-amber-500 to-amber-700'],
            ['Paid', $ledger['formatted']['paid'], 'from-emerald-500 to-emerald-700'],
            ['Late fee', $ledger['formatted']['late_fee'], 'from-violet-500 to-violet-700'],
            ['Outstanding', $ledger['formatted']['outstanding'], 'from-rose-500 to-rose-700'],
        ] as [$label, $value, $grad])
            <div class="erp-card overflow-hidden">
                <div class="bg-gradient-to-br {{ $grad }} px-4 py-3 text-white">
                    <div class="text-xs font-semibold uppercase tracking-wide opacity-90">{{ $label }}</div>
                    <div class="mt-1 text-xl font-bold">{{ $value }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mb-6">
    <x-data-table :headers="['Invoice', 'Due', 'Original', 'Waived', 'Paid', 'Outstanding', 'Status']">
        @forelse ($ledger['invoices'] as $invoice)
            <tr>
                <td class="font-mono text-xs">{{ $invoice->invoice_no }}</td>
                <td>{{ optional($invoice->due_on)->format('d M Y') }}</td>
                <td>{{ \App\Support\Money::format($invoice->original_amount) }}</td>
                <td>{{ \App\Support\Money::format($invoice->waived_amount) }}</td>
                <td>{{ \App\Support\Money::format($invoice->paid_amount) }}</td>
                <td class="font-semibold">{{ \App\Support\Money::format($invoice->outstanding_amount) }}</td>
                <td><x-status-pill :status="$invoice->status" /></td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No invoices yet. Publish a fee plan for this class.</td></tr>
        @endforelse
    </x-data-table>
    </div>

    <x-data-table :headers="['Receipt', 'Paid on', 'Mode', 'Amount', 'Status', '']">
        @forelse ($ledger['payments'] as $payment)
            <tr>
                <td class="font-mono text-xs">{{ $payment->receipt?->receipt_no ?? '—' }}</td>
                <td>{{ optional($payment->paid_on)->format('d M Y') }}</td>
                <td class="uppercase">{{ $payment->mode }}</td>
                <td>{{ \App\Support\Money::format($payment->amount) }}</td>
                <td><x-status-pill :status="$payment->status" /></td>
                <td class="text-right">
                    @if ($payment->status === 'posted' && auth()->user()->hasPermission('fees.collect'))
                        <form method="POST" action="{{ route('fees.payments.reverse', $payment) }}" class="inline flex flex-col items-end gap-1">
                            @csrf
                            <input name="reason" class="erp-input max-w-[140px] text-xs" placeholder="Reason" required>
                            <button class="erp-btn-danger erp-btn-sm" data-confirm-archive data-confirm-title="Reverse payment?" data-confirm-body="Invoice allocations will be rolled back.">Reverse</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No payments recorded.</td></tr>
        @endforelse
    </x-data-table>
@endsection