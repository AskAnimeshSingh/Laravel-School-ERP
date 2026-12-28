@extends('layouts.app')

@section('title', $exam->name)

@section('content')
    <x-page-hero :title="$exam->name" :subtitle="'Status: '.str_replace('_', ' ', $exam->status)">
        <x-slot:actions>
            <a href="{{ route('exams.index') }}" class="erp-btn-secondary erp-btn-sm">All exams</a>
            @if ($exam->isPublished())
                <a href="{{ route('exams.report-cards.index', $exam) }}" class="erp-btn-primary erp-btn-sm">Report cards</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-6 lg:grid-cols-2">
        @if (auth()->user()->hasPermission('exams.manage'))
            <form method="POST" action="{{ route('exams.subjects.store', $exam) }}" class="erp-card space-y-4 p-6">
                @csrf
                <h2 class="text-lg font-semibold text-slate-900">Add subject</h2>
                <div>
                    <label class="erp-label">Class</label>
                    <select name="school_class_id" class="erp-input" required>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="erp-label">Subject</label>
                    <select name="subject_id" class="erp-input" required>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label class="erp-label">Maximum marks<input type="number" name="max_marks" class="erp-input mt-1" value="100" min="1" required></label>
                    <label class="erp-label">Pass marks<input type="number" name="pass_marks" class="erp-input mt-1" value="33" min="0" required></label>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_descriptive" value="1">
                    Descriptive assessment
                </label>
                <button class="erp-btn-accent erp-btn-sm">Add subject</button>
            </form>
        @endif

        <div class="erp-card p-6">
            <h2 class="mb-4 text-lg font-semibold text-slate-900">Subjects</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($exam->examSubjects as $examSubject)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div>
                            <div class="font-medium">{{ $examSubject->subject?->name }} — {{ $examSubject->schoolClass?->name }}</div>
                            @if ($examSubject->is_descriptive)
                                <span class="text-xs text-slate-500">Descriptive</span>
                            @endif
                        </div>
                        @if (auth()->user()->hasPermission('exams.marks'))
                            <select class="erp-input erp-btn-sm max-w-[10rem]" aria-label="Marks grid section" onchange="if(this.value) location.href=this.value">
                                <option value="">Marks grid…</option>
                                @foreach ($sections as $section)
                                    @if ($section->school_class_id === $examSubject->school_class_id)
                                        <option value="{{ route('exams.marks.edit', [$examSubject, 'section_id' => $section->id]) }}">
                                            Section {{ $section->name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No subjects yet.</li>
                @endforelse
            </ul>

            @if (auth()->user()->hasPermission('exams.publish'))
                <div class="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if (! $exam->isPublished())
                        <form method="POST" action="{{ route('exams.submit-publish', $exam) }}">
                            @csrf
                            <button class="erp-btn-secondary erp-btn-sm">Submit for publish</button>
                        </form>
                        <form method="POST" action="{{ route('exams.publish', $exam) }}">
                            @csrf
                            <button class="erp-btn-primary erp-btn-sm">Publish results</button>
                        </form>
                    @endif
                </div>
                @if ($exam->examSubjects->isNotEmpty() && ! $exam->isPublished())
                    <form method="POST" action="{{ route('exams.marks.approve', $exam->examSubjects->first()) }}" class="mt-2">
                        @csrf
                        <button class="erp-btn-secondary erp-btn-sm">Approve submitted marks</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
@endsection