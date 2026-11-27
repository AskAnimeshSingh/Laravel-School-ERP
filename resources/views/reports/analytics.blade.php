@extends('layouts.app')

@section('title', 'Reports Analytics')

@section('content')
    <x-page-hero title="Analytics" subtitle="Collection trend · attendance · dues aging">
        <x-slot:actions>
            <a href="{{ route('reports.index') }}" class="erp-btn-secondary erp-btn-sm">Reports hub</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mb-6 erp-card p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fee collection (last 14 days)</div>
        <table class="mt-4 w-full text-sm">
            <tbody>
                @foreach ($trend as $date => $total)
                    <tr>
                        <td class="w-32 py-1 text-slate-600">{{ $date }}</td>
                        <td class="py-1">
                            <div class="flex items-center gap-2">
                                <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, ($total / $maxTrend) * 100) }}%"></div>
                                </div>
                                <span class="w-24 text-right font-mono text-xs">{{ $money::format($total) }}</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <div class="erp-card p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Student attendance ({{ $attendance['days'] }} days)</div>
            <div class="mt-3 text-3xl font-bold text-emerald-700">{{ $attendance['percentage'] }}%</div>
            <p class="mt-1 text-sm text-slate-500">{{ $attendance['present'] }} present of {{ $attendance['total'] }} marks</p>
            <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-sky-600" style="width: {{ min(100, $attendance['percentage']) }}%"></div>
            </div>
        </div>

        <div class="erp-card p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Outstanding dues aging</div>
            <table class="mt-4 w-full text-sm">
                @foreach ($aging as $bucket => $amount)
                    <tr>
                        <td class="py-1 text-slate-600">{{ $bucket }} days</td>
                        <td class="py-1">
                            <div class="flex items-center gap-2">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-amber-500" style="width: {{ $amount > 0 ? min(100, ($amount / $agingMax) * 100) : 0 }}%"></div>
                                </div>
                                <span class="w-24 text-right font-mono text-xs">{{ $money::format($amount) }}</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </div>
@endsection