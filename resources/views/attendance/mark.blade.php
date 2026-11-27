@extends('layouts.app')

@section('title', 'Mark Attendance')

@section('content')
    <x-page-hero :title="$section->label()" :subtitle="'Attendance for '.$date->format('D, d M Y').' · edit window '.$windowHours.'h after submit'">
        <x-slot:actions>
            <button type="button" class="erp-btn-success erp-btn-sm" data-att-bulk-present>Mark all Present</button>
            <a href="{{ route('attendance.index') }}" class="erp-btn-secondary erp-btn-sm">Back</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('attendance.store') }}">
        @csrf
        <input type="hidden" name="section_id" value="{{ $section->id }}">
        <input type="hidden" name="date" value="{{ $date->toDateString() }}">

        <x-data-table :headers="['#', 'Student', 'Admission', 'Status', 'Lock info']">
            <x-slot:toolbar>
                <div class="text-sm text-slate-600">
                    Tap status chips. Sticky bar keeps totals in view on mobile.
                </div>
                <div class="flex gap-3 text-xs font-bold">
                    <span>P <span data-att-count="present">0</span></span>
                    <span>A <span data-att-count="absent">0</span></span>
                    <span>L <span data-att-count="late">0</span></span>
                    <span>Lv <span data-att-count="leave">0</span></span>
                </div>
            </x-slot:toolbar>

            @forelse ($students as $index => $student)
                @php
                    $row = $existing->get($student->id);
                    $status = $row?->status ?? 'present';
                    $locked = $row?->isLocked();
                @endphp
                <tr data-att-row>
                    <td class="text-slate-400">{{ $index + 1 }}</td>
                    <td class="font-semibold">{{ $student->fullName() }}</td>
                    <td class="font-mono text-xs">{{ $student->admission_no }}</td>
                    <td>
                        <input type="hidden" name="rows[{{ $index }}][student_id]" value="{{ $student->id }}">
                        <input type="hidden" name="rows[{{ $index }}][status]" value="{{ $status }}" data-att-value>
                        <div class="flex flex-wrap gap-1 {{ $locked ? 'pointer-events-none opacity-60' : '' }}">
                            @foreach (['present','absent','late','leave'] as $st)
                                <button type="button"
                                    class="att-chip {{ $status === $st ? 'is-'.$st : '' }}"
                                    data-att-status="{{ $st }}">{{ strtoupper(substr($st,0,1)) }}</button>
                            @endforeach
                        </div>
                    </td>
                    <td class="text-xs text-slate-500">
                        @if ($locked)
                            Locked — use Corrections queue
                        @elseif ($row?->submitted_at)
                            Saved {{ $row->submitted_at->diffForHumans() }}
                        @else
                            Fresh mark
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No active students in this section.</td></tr>
            @endforelse
        </x-data-table>

        @if ($students->isNotEmpty())
            <div class="att-sticky-bar">
                <div class="text-sm">
                    <strong data-att-count="total">{{ $students->count() }}</strong> students ·
                    Present <span data-att-count="present">0</span> ·
                    Absent <span data-att-count="absent">0</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" name="lock_now" value="1"> Lock after save (one-time)
                    </label>
                    <button class="erp-btn-accent">Submit attendance</button>
                </div>
            </div>
        @endif
    </form>
@endsection
