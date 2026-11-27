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
                                <input type="number" step="0.01" name="marks[{{ $student->id }}][marks_obtained]" class="erp-input w-28" value="{{ old('marks.'.$student->id.'.marks_obtained', $entry?->marks_obtained) }}">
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

    <form method="POST" action="{{ route('exams.marks.submit', $examSubject) }}" class="mt-3">
        @csrf
        <input type="hidden" name="section_id" value="{{ $sectionId }}">
        <button class="erp-btn-secondary erp-btn-sm">Submit for approval</button>
    </form>
@endsection