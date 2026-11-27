@extends('layouts.app')

@section('title', 'Fee Reports')

@section('content')
    <x-page-hero title="Fee reports" subtitle="Today's collection · defaulters · daily cash closing">
        <x-slot:actions>
            <a href="{{ route('fees.reports.export') }}" class="erp-btn-secondary erp-btn-sm">Export defaulters CSV</a>
            <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">Fee hub</a>
        </x-slot:actions>
    </x-page-hero>

    @if ($summary)
        <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ([
                ['Cash', $summary['cash']],
                ['UPI', $summary['upi']],
                ['Bank', $summary['bank']],
                ['Cheque', $summary['cheque']],
                ['Total', $summary['total']],
            ] as [$label, $amount])
                <div class="erp-card p-4">
                    <div class="text-xs font-semibold uppercase text-slate-500">{{ $label }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ \App\Support\Money::format($amount) }}</div>
                </div>
            @endforeach
        </div>
        <p class="mb-4 text-sm text-slate-600">Collection date: <strong>{{ $today }}</strong> · {{ $summary['receipt_count'] }} receipts · Session dues {{ \App\Support\Money::format($totalDues) }}</p>
    @endif

    @if (auth()->user()->hasPermission('fees.collect') || auth()->user()->isManagement())
        <form method="POST" action="{{ route('fees.closing.store') }}" class="erp-card mb-6 flex flex-wrap items-end gap-3 p-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">Close day</label>
                <input type="text" name="closing_date" class="erp-input js-datepicker" value="{{ $today }}" autocomplete="off">
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1 block text-sm font-medium">Notes</label>
                <input name="notes" class="erp-input" placeholder="Optional">
            </div>
            <button class="erp-btn-primary" data-confirm-archive data-confirm-title="Close cash for the day?" data-confirm-body="Totals will be saved for audit.">Close day</button>
        </form>
    @endif

    <x-data-table :headers="['Student', 'Class', 'Outstanding', 'Overdue days', '']">
        <x-slot:toolbar>
            <div class="text-sm font-semibold text-slate-700">{{ ($fullDefaulters ?? false) ? 'All defaulters' : 'Top defaulters' }}</div>
            @unless ($fullDefaulters ?? false)
                <a href="{{ route('fees.reports.defaulters') }}" class="erp-btn-secondary erp-btn-sm">View all</a>
            @endunless
        </x-slot:toolbar>
        @forelse ($defaulters as $row)
            @php $s = $row['student']; @endphp
            <tr>
                <td>
                    <div class="font-semibold">{{ $s->fullName() }}</div>
                    <div class="font-mono text-xs text-slate-500">{{ $s->admission_no }}</div>
                </td>
                <td>{{ $s->schoolClass?->name }} {{ $s->section?->name }}</td>
                <td class="font-semibold text-rose-700">{{ \App\Support\Money::format($row['outstanding']) }}</td>
                <td>{{ $row['overdue_days'] }}</td>
                <td class="text-right">
                    <a href="{{ route('fees.ledger.show', $s) }}" class="erp-btn-secondary erp-btn-sm">Ledger</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No overdue defaulters.</td></tr>
        @endforelse
    </x-data-table>
@endsection