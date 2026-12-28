@extends('layouts.app')

@section('title', 'Attendance')

@section('content')
    <x-page-hero title="Attendance Hub" subtitle="Daily marking · bulk present · lock window · corrections">
        <x-slot:actions>
            <a href="{{ route('attendance.reports') }}" class="erp-btn-secondary erp-btn-sm">Reports</a>
            <a href="{{ route('attendance.corrections.index') }}" class="erp-btn-secondary erp-btn-sm">Corrections</a>
            <a href="{{ route('attendance.leaves.index') }}" class="erp-btn-secondary erp-btn-sm">Student leave</a>
            </x-slot:actions>
    </x-page-hero>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['Present', $summary['present'], 'from-emerald-500 to-emerald-700'],
            ['Absent', $summary['absent'], 'from-rose-500 to-rose-700'],
            ['Late', $summary['late'], 'from-amber-500 to-amber-700'],
            ['Leave', $summary['leave'], 'from-violet-500 to-violet-700'],
            ['Unmarked', $summary['unmarked'], 'from-slate-500 to-slate-700'],
        ] as [$label, $value, $grad])
            <div class="erp-card overflow-hidden">
                <div class="bg-gradient-to-br {{ $grad }} px-4 py-3 text-white">
                    <div class="text-xs font-semibold uppercase tracking-wide opacity-90">{{ $label }}</div>
                    <div class="mt-1 text-3xl font-bold">{{ $value }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="erp-card p-5">
        <h2 class="text-lg font-semibold text-slate-900">Mark class attendance</h2>
        <p class="mt-1 text-sm text-slate-500">Choose a section you are allowed to mark. Teachers only see assigned classes.</p>

        <form method="GET" action="{{ route('attendance.mark') }}" class="mt-4 grid gap-3 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Section</label>
                <select name="section_id" class="erp-input" required>
                    <option value="">Select section</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}">{{ $section->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Date</label>
                <input type="text" name="date" class="erp-input js-datepicker" value="{{ $date }}" placeholder="dd/mm/yyyy" autocomplete="off" required>
            </div>
            <div class="flex items-end">
                <button class="erp-btn-primary w-full">Open attendance sheet</button>
            </div>
        </form>

        @if ($sections->isEmpty())
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                No markable sections for your account. Ask Principal/IT to allocate your class.
            </div>
        @endif
    </div>
@endsection
