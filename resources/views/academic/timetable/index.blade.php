@extends('layouts.app')

@section('title', 'Timetable')

@section('content')
    <x-page-hero title="Timetable" subtitle="Section schedules">
        <x-slot:actions>
            <a href="{{ route('exams.index') }}" class="erp-btn-secondary erp-btn-sm">Exams hub</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="GET" class="erp-card mb-6 flex flex-wrap items-end gap-3 p-4">
        <div>
            <label class="erp-label">Section</label>
            <select name="section_id" class="erp-input" onchange="this.form.submit()">
                <option value="">Select…</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" @selected($sectionId === $section->id)">
                        {{ $section->schoolClass?->name }} — {{ $section->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    @if ($sectionId && auth()->user()->hasPermission('timetable.manage'))
        <form method="POST" action="{{ route('timetable.publish', $sectionId) }}" class="mb-6">
            @csrf
            <button class="erp-btn-primary erp-btn-sm">Publish section timetable</button>
        </form>
    @endif

    @if ($sectionId)
        @if (auth()->user()->hasPermission('timetable.manage'))
            <form method="POST" action="{{ route('timetable.store') }}" class="erp-card mb-6 grid gap-3 p-4 md:grid-cols-3">
                @csrf
                <input type="hidden" name="section_id" value="{{ $sectionId }}">
                @php($section = $sections->firstWhere('id', $sectionId))
                <input type="hidden" name="school_class_id" value="{{ $section?->school_class_id }}">
                <div>
                    <label class="erp-label">Day (1=Mon)</label>
                    <input type="number" min="1" max="7" name="day_of_week" class="erp-input" required value="{{ old('day_of_week', 1) }}">
                </div>
                <div>
                    <label class="erp-label">Period</label>
                    <input type="number" min="1" max="12" name="period_number" class="erp-input" required value="{{ old('period_number', 1) }}">
                </div>
                <div>
                    <label class="erp-label">Subject</label>
                    <select name="subject_id" class="erp-input">
                        <option value="">—</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="erp-label">Teacher</label>
                    <select name="teacher_id" class="erp-input">
                        <option value="">—</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="replace" value="1"> Replace if the period is filled</label>
                    <button class="erp-btn-accent erp-btn-sm">Save slot</button>
                </div>
            </form>
        @endif

        <x-data-table :headers="['Day', 'Period', 'Subject', 'Teacher', 'Status']">
            @forelse ($slots as $slot)
                <tr>
                    <td>{{ $slot->day_of_week }}</td>
                    <td>{{ $slot->period_number }}</td>
                    <td>{{ $slot->subject?->name ?? '—' }}</td>
                    <td>{{ $slot->teacher?->name ?? '—' }}</td>
                    <td><x-status-pill :status="$slot->status" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No slots yet.</td></tr>
            @endforelse
        </x-data-table>
    @endif
@endsection