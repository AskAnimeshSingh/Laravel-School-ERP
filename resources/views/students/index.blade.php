@extends('layouts.app')

@section('title', 'Students')

@section('content')
    <x-page-hero title="Students" subtitle="Admitted students only · permanent admission numbers · not the enquiry list">
        <x-slot:actions>
            @canany(['students.update', 'admissions.approve'])
                <a href="{{ route('students.corrections.index') }}" class="erp-btn-secondary erp-btn-sm">Correction requests</a>
            @endcanany
            @canany(['students.create', 'admissions.approve'])
                <a href="{{ route('students.create') }}" class="erp-btn-primary erp-btn-sm">+ Direct admission</a>
            @endcanany
            @if (auth()->user()->hasPermission('imports.run'))
                <a href="{{ route('imports.create', ['module' => 'students']) }}" class="erp-btn-secondary erp-btn-sm">Bulk admit (CSV)</a>
            @endif
            <a href="{{ route('enquiries.index') }}" class="erp-btn-accent erp-btn-sm">Enquiry pipeline</a>
            <a href="{{ route('students.export', request()->query()) }}" class="erp-btn-secondary erp-btn-sm">Export CSV</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Student', 'Admission', 'Class / Section', 'Status', '']">
        <x-slot:toolbar>
            <form class="flex flex-wrap gap-2">
                <input name="q" value="{{ request('q') }}" class="erp-input max-w-xs" placeholder="Search name or admission no">
                <select name="school_class_id" class="erp-input max-w-[160px]">
                    <option value="">All classes</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected(request('school_class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="erp-input max-w-[140px]">
                    @foreach (['active','archived','withdrawn'] as $status)
                        <option value="{{ $status }}" @selected(request('status', 'active') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <button class="erp-btn-primary erp-btn-sm">Filter</button>
            </form>
            <div class="text-xs font-semibold text-slate-500">{{ $students->total() }} records</div>
        </x-slot:toolbar>

        @forelse ($students as $student)
            <tr>
                <td>
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-600 to-sky-700 text-sm font-bold text-white">
                            {{ strtoupper(substr($student->first_name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="font-semibold text-slate-900">{{ $student->fullName() }}</div>
                            <div class="text-xs text-slate-500">{{ optional($student->date_of_birth)->format('d M Y') ?: 'DOB n/a' }}</div>
                        </div>
                    </div>
                </td>
                <td class="font-mono text-xs font-semibold">{{ $student->admission_no }}</td>
                <td>
                    <div class="font-medium">{{ $student->schoolClass?->name ?: '—' }}</div>
                    <div class="text-xs text-slate-500">Sec {{ $student->section?->name ?: '—' }}</div>
                </td>
                <td><x-status-pill :status="$student->status" /></td>
                <td class="text-right">
                    <div class="flex flex-wrap justify-end gap-1">
                        <a href="{{ route('students.show', $student) }}" class="erp-btn-secondary erp-btn-sm">View</a>
                        @can('students.update')
                            <a href="{{ route('students.edit', $student) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                        @endcan
                        @can('fees.ledger.view')
                            <a href="{{ route('fees.ledger.show', $student) }}" class="erp-btn-secondary erp-btn-sm">Fees</a>
                        @endcan
                        @can('students.archive')
                            @if (! $student->isArchived())
                                <form method="POST" action="{{ route('students.archive', $student) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="erp-btn-secondary erp-btn-sm" data-confirm-archive data-confirm-title="Archive student" data-confirm-body="Student will be archived (soft delete). Admission number is never reused.">Archive</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                    No students yet. Start with an enquiry and admit them.
                </td>
            </tr>
        @endforelse

        <x-slot:footer>{{ $students->links() }}</x-slot:footer>
    </x-data-table>
@endsection
