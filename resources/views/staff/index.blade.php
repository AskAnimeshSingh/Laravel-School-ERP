@extends('layouts.app')

@section('title', 'Staff & Payroll')

@section('content')
    <x-page-hero title="Staff & Payroll" subtitle="Profiles · attendance · leave · salary · payroll">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('staff.profiles.create') }}" class="erp-btn-accent erp-btn-sm">+ New staff</a>
                @if (auth()->user()->hasPermission('imports.run'))
                    <a href="{{ route('imports.create', ['module' => 'staff']) }}" class="erp-btn-secondary erp-btn-sm">Import</a>
                @endif
            </x-slot:actions>
        @endif
    </x-page-hero>

    <div class="mb-4 text-sm text-slate-600">{{ $appointedCount }} appointed staff</div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <a href="{{ route('staff.profiles.index') }}" class="erp-card block p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Profiles</div>
            <div class="mt-2 text-lg font-semibold">Staff records</div>
            <p class="mt-1 text-sm text-slate-500">Appointment workflow · documents</p>
        </a>

        @if ($canAttendance)
            <a href="{{ route('staff.attendance.index') }}" class="erp-card block p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-sky-700">Attendance</div>
                <div class="mt-2 text-lg font-semibold">Daily mark</div>
            </a>
        @endif

        @if ($canLeave)
            <a href="{{ route('staff.leave.index') }}" class="erp-card block p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Leave</div>
                <div class="mt-2 text-lg font-semibold">Requests</div>
            </a>
        @endif

        @if ($canSalary)
            <div class="erp-card p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Salary</div>
                <p class="mt-2 text-sm text-slate-500">Open a staff profile → salary tab via profile show.</p>
            </div>
        @endif

        @if ($canPayroll)
            <a href="{{ route('staff.payroll.index') }}" class="erp-card block p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Payroll</div>
                <div class="mt-2 text-lg font-semibold">Monthly run</div>
            </a>
        @endif
    </div>
@endsection