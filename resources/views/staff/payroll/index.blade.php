@extends('layouts.app')

@section('title', 'Payroll')

@section('content')
    <x-page-hero title="Payroll runs" subtitle="Monthly payslip generation" />

    <form method="POST" action="{{ route('staff.payroll.run') }}" class="erp-card mb-6 flex flex-wrap items-end gap-3 p-4">
        @csrf
        <div>
            <label class="text-sm">Year</label>
            <input name="year" type="number" class="erp-input mt-1" value="{{ now()->year }}" required>
        </div>
        <div>
            <label class="text-sm">Month</label>
            <input name="month" type="number" min="1" max="12" class="erp-input mt-1" value="{{ now()->month }}" required>
        </div>
        <button class="erp-btn-primary erp-btn-sm">Run payroll</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="p-3">Period</th><th class="p-3">Staff</th><th class="p-3">Net</th><th class="p-3">Status</th></tr>
            </thead>
            <tbody>
                @foreach ($runs as $run)
                    <tr class="border-t">
                        <td class="p-3"><a href="{{ route('staff.payroll.show', $run) }}" class="text-emerald-700">{{ $run->periodLabel() }}</a></td>
                        <td class="p-3">{{ $run->staff_count }}</td>
                        <td class="p-3">₹{{ $run->total_net }}</td>
                        <td class="p-3">{{ $run->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $runs->links() }}</div>
@endsection