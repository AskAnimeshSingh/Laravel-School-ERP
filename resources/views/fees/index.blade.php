@extends('layouts.app')

@section('title', 'Fee Management')

@section('content')
    <x-page-hero title="Fee Management" subtitle="Structure · collection · ledgers · waivers · reports">
        <x-slot:actions>
            @if ($canStructure)
                <a href="{{ route('fees.plans.create') }}" class="erp-btn-accent erp-btn-sm">+ New plan</a>
            @endif
            @if ($canCollect)
                <a href="{{ route('fees.collect.create') }}" class="erp-btn-primary erp-btn-sm">Collect fees</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <a href="{{ route('fees.estimate') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-teal-200">
            <div class="text-xs font-semibold uppercase tracking-wide text-teal-700">Estimate</div>
            <div class="mt-2 text-lg font-semibold text-slate-900">Parent fee quote</div>
            <p class="mt-1 text-sm text-slate-500">Whole-year fixed vs optional for enquiry desk</p>
        </a>

        <a href="{{ route('fees.plans.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-emerald-200">
            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Plans</div>
            <div class="mt-2 text-lg font-semibold text-slate-900">Fee structure</div>
            <p class="mt-1 text-sm text-slate-500">Class-wise instalments · publish via approval</p>
        </a>

        @if ($canCollect)
            <a href="{{ route('fees.collect.create') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-sky-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-sky-700">Collect</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Record payment</div>
                <p class="mt-1 text-sm text-slate-500">Cash · UPI · bank · cheque with receipt</p>
            </a>
        @endif

        <div class="erp-card p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Ledger</div>
            <div class="mt-2 text-lg font-semibold text-slate-900">Student account</div>
            <form method="GET" action="{{ route('students.index') }}" class="mt-3 flex gap-2">
                <input name="q" class="erp-input flex-1" placeholder="Admission no or name">
                <button class="erp-btn-secondary erp-btn-sm">Find</button>
            </form>
            <p class="mt-2 text-xs text-slate-500">Open the student profile, then use Fee ledger.</p>
        </div>

        @if ($canWaiver)
            <a href="{{ route('fees.waivers.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-amber-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Waivers</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Concessions</div>
                <p class="mt-1 text-sm text-slate-500">Verify → recommend → approve workflow</p>
            </a>
        @endif

        @if ($canReports)
            <a href="{{ route('fees.reports.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-rose-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Reports</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Collection & defaulters</div>
                <p class="mt-1 text-sm text-slate-500">Today summary · CSV · daily closing</p>
            </a>
        @endif

        @if ($canStructure)
            <a href="{{ route('fees.heads.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-slate-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-600">Heads</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Fee heads</div>
                <p class="mt-1 text-sm text-slate-500">Tuition · annual · exam codes</p>
            </a>
        @endif
    </div>
@endsection