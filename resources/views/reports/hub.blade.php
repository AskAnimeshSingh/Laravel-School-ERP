@extends('layouts.app')

@section('title', 'Reports Hub')

@section('content')
    <x-page-hero title="Reports Hub" subtitle="Catalog · analytics · CSV exports with audit trail">
        <x-slot:actions>
            <a href="{{ route('reports.analytics') }}" class="erp-btn-secondary erp-btn-sm">Analytics</a>
            @if ($canImport)
                <a href="{{ route('imports.index') }}" class="erp-btn-accent erp-btn-sm">Import Center</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    @foreach ($labels as $category => $label)
        @php $items = $grouped->get($category); @endphp
        @if ($items && $items->isNotEmpty())
            <div class="mb-6">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($items as $report)
                        <div class="erp-card flex flex-col p-5">
                            <div class="text-lg font-semibold text-slate-900">{{ $report->name }}</div>
                            @if ($report->name_hi)
                                <div class="text-sm text-slate-500">{{ $report->name_hi }}</div>
                            @endif
                            @if ($report->supports_export)
                                <form method="GET" action="{{ route('reports.export', $report->key) }}" class="mt-4 space-y-2">
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="date" name="from" class="erp-input text-xs" aria-label="From date">
                                        <input type="date" name="to" class="erp-input text-xs" aria-label="To date">
                                    </div>
                                    <button name="format" value="csv" class="erp-btn-secondary erp-btn-sm">Excel (CSV)</button>
                                    <button name="format" value="print" class="erp-btn-secondary erp-btn-sm" formtarget="_blank">Print / PDF</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    @if ($grouped->isEmpty())
        <div class="erp-card p-8 text-center text-slate-500">No reports available for your role.</div>
    @endif
@endsection