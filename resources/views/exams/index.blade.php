@extends('layouts.app')

@section('title', 'Examinations')

@section('content')
    <x-page-hero title="Examinations" subtitle="Marks entry, approval, and report cards">
        <x-slot:actions>
            @if (auth()->user()->hasPermission('exams.manage'))
                <a href="{{ route('exams.create') }}" class="erp-btn-accent erp-btn-sm">+ New exam</a>
            @endif
            <a href="{{ route('homework.index') }}" class="erp-btn-secondary erp-btn-sm">Homework</a>
            <a href="{{ route('timetable.index') }}" class="erp-btn-secondary erp-btn-sm">Timetable</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card p-4">
        <x-data-table :headers="['Exam', 'Type', 'Status', 'Subjects', '']">
            @forelse ($examinations as $exam)
                <tr>
                    <td>
                        <div class="font-semibold text-slate-900">{{ $exam->name }}</div>
                        <div class="text-xs text-slate-500">Session #{{ $exam->academic_session_id }}</div>
                    </td>
                    <td class="text-sm">{{ ucfirst($exam->exam_type) }}</td>
                    <td><x-status-pill :status="$exam->status" /></td>
                    <td>{{ $exam->examSubjects->count() }}</td>
                    <td class="text-right">
                        <a href="{{ route('exams.show', $exam) }}" class="erp-btn-primary erp-btn-sm">Open</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-slate-500">No examinations for this session.</td>
                </tr>
            @endforelse
        </x-data-table>
    </div>
@endsection