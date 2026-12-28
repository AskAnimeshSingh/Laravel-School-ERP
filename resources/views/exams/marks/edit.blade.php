@extends('layouts.app')

@section('title', 'Marks entry')

@section('content')
    <x-page-hero :title="$examSubject->subject?->name" :subtitle="$examSubject->examination?->name">
        <x-slot:actions>
            <a href="{{ route('exams.show', $examSubject->examination) }}" class="erp-btn-secondary erp-btn-sm">Back to exam</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('exams.marks.store', $examSubject) }}" class="erp-card overflow-x-auto p-4">
        @csrf
        <input type="hidden" name="section_id" value="{{ $sectionId }}">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500">
                    <th class="px-2 py-2">Student</th>
                    @if ($descriptive)
                        <th class="px-2 py-2">Grade</th>
                        <th class="px-2 py-2">Remark</th>
                    @else
                        <th class="px-2 py-2">Marks</th>
                    @endif
                    <th class="px-2 py-2">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($grid as $row)
                    @php($student = $row['student'])
                    @php($entry = $row['entry'])
                    <tr class="border-t border-slate-100">
                        <td class="px-2 py-2 font-medium">{{ $student->admission_no }} — {{ $student->first_name }}</td>
                        @if ($descriptive)
                            <td class="px-2 py-2">
                                <input name="marks[{{ $student->id }}][grade]" class="erp-input w-24" value="{{ old('marks.'.$student->id.'.grade', $entry?->grade) }}">
                            </td>
                            <td class="px-2 py-2">
                                <input name="marks[{{ $student->id }}][descriptive_remark]" class="erp-input" value="{{ old('marks.'.$student->id.'.descriptive_remark', $entry?->descriptive_remark) }}">
                            </td>
                        @else
                            <td class="px-2 py-2">
                                <input type="number" step="0.01" min="0" max="{{ (float) $examSubject->max_marks }}" name="marks[{{ $student->id }}][marks_obtained]" class="erp-input w-28" value="{{ old('marks.'.$student->id.'.marks_obtained', $entry?->marks_obtained) }}">
                            </td>
                        @endif
                        <td class="px-2 py-2 text-slate-500">{{ $entry?->status ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 flex flex-wrap gap-2">
            <button class="erp-btn-primary erp-btn-sm">Save draft</button>
        </div>
    </form>

    @unless ($descriptive)
        <p class="mt-2 text-sm text-slate-500">Maximum {{ (float) $examSubject->max_marks }} · pass {{ (float) $examSubject->pass_marks }}. Leave blank if absent.</p>
    @endunless

    @php($published = $grid->filter(fn ($row) => $row['entry']?->status === 'published'))
    @if ($published->isNotEmpty())
        <section class="erp-card mt-4 p-4">
            <h2 class="font-semibold">Correct a published result</h2>
            <p class="mb-3 text-sm text-slate-500">The published mark stays on record. Management must approve the new one.</p>
            @foreach ($published as $row)
                <form method="POST" action="{{ route('exams.marks.correct', $row['entry']) }}" class="mb-2 flex flex-wrap items-center gap-2 text-sm">
                    @csrf
                    <span class="w-44 truncate">{{ $row['student']->fullName() }}</span>
                    @if ($descriptive)
                        <input name="grade" class="erp-input max-w-[6rem]" value="{{ $row['entry']->grade }}" aria-label="Grade">
                        <input name="descriptive_remark" class="erp-input max-w-xs" value="{{ $row['entry']->descriptive_remark }}" aria-label="Remark">
                    @else
                        <input type="number" step="0.01" min="0" max="{{ (float) $examSubject->max_marks }}" name="marks_obtained" class="erp-input max-w-[7rem]" value="{{ $row['entry']->marks_obtained }}" aria-label="Marks">
                    @endif
                    <input name="reason" class="erp-input max-w-xs" placeholder="Reason" required>
                    <button class="erp-btn-secondary erp-btn-sm">Request correction</button>
                </form>
            @endforeach
        </section>
    @endif

    <form method="POST" action="{{ route('exams.marks.submit', $examSubject) }}" class="mt-3">
        @csrf
        <input type="hidden" name="section_id" value="{{ $sectionId }}">
        <button class="erp-btn-secondary erp-btn-sm">Submit for approval</button>
    </form>
@endsection