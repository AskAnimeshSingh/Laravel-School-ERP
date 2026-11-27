@extends('layouts.app')

@section('title', 'Attendance Reports')

@section('content')
    <x-page-hero title="Attendance Reports" subtitle="Daily / range registers with status breakdown">
        <x-slot:actions>
            <a href="{{ route('attendance.index') }}" class="erp-btn-secondary erp-btn-sm">Back to hub</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mb-4 grid gap-3 sm:grid-cols-4">
        @foreach (['present','absent','late','leave'] as $status)
            <div class="erp-card p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $status }}</div>
                <div class="mt-1 text-2xl font-bold">{{ $summary[$status] ?? 0 }}</div>
            </div>
        @endforeach
    </div>

    <form class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="from" value="{{ $from }}" class="erp-input js-datepicker max-w-[160px]" placeholder="dd/mm/yyyy" autocomplete="off">
        <input type="text" name="to" value="{{ $to }}" class="erp-input js-datepicker max-w-[160px]" placeholder="dd/mm/yyyy" autocomplete="off">
        <select name="school_class_id" class="erp-input max-w-[160px]">
            <option value="">All classes</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected(request('school_class_id') == $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
        <button class="erp-btn-primary erp-btn-sm">Apply</button>
    </form>

    <x-data-table :headers="['Date', 'Student', 'Class', 'Status', 'Marked by', 'Correction']">
        @forelse ($rows as $row)
            <tr>
                <td>{{ $row->attendance_date->format('d-m-Y') }}</td>
                <td class="font-semibold">{{ $row->student?->fullName() }}</td>
                <td>{{ $row->schoolClass?->name }}-{{ $row->section?->name }}</td>
                <td><x-status-pill :status="$row->status" /></td>
                <td class="text-xs text-slate-500">{{ $row->marker?->name ?: '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('attendance.corrections.store', $row) }}" class="flex min-w-[220px] flex-col gap-1">
                        @csrf
                        <select name="new_status" class="erp-input py-1 text-xs">
                            @foreach (['present','absent','late','leave'] as $st)
                                <option value="{{ $st }}" @selected($st !== $row->status)>{{ $st }}</option>
                            @endforeach
                        </select>
                        <input name="reason" class="erp-input py-1 text-xs" placeholder="Reason" required>
                        <button class="erp-btn-ghost erp-btn-sm">Request fix</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No rows in range.</td></tr>
        @endforelse
        <x-slot:footer>{{ $rows->links() }}</x-slot:footer>
    </x-data-table>
@endsection
