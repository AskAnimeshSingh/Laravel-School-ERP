@extends('layouts.app')

@section('title', 'Edit homework')

@section('content')
    <x-page-hero title="Edit homework draft">
        <x-slot:actions>
            <a href="{{ route('homework.index') }}" class="erp-btn-secondary erp-btn-sm">Back</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('homework.update', $homework) }}" class="erp-card max-w-2xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <div>
            <label class="erp-label">Title</label>
            <input name="title" class="erp-input" required value="{{ old('title', $homework->title) }}">
        </div>
        <div>
            <label class="erp-label">Class</label>
            <select name="school_class_id" class="erp-input" required>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('school_class_id', $homework->school_class_id) == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="erp-label">Section (optional)</label>
            <select name="section_id" class="erp-input">
                <option value="">All sections</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" @selected(old('section_id', $homework->section_id) == $section->id)>{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="erp-label">Subject</label>
            <select name="subject_id" class="erp-input">
                <option value="">—</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected(old('subject_id', $homework->subject_id) == $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="erp-label">Due on</label>
            <input type="text" name="due_on" class="erp-input js-datepicker" required value="{{ old('due_on', $homework->due_on->format('Y-m-d')) }}">
        </div>
        <div>
            <label class="erp-label">Description</label>
            <textarea name="description" class="erp-input" rows="4">{{ old('description', $homework->description) }}</textarea>
        </div>
        <button class="erp-btn-primary">Save draft</button>
    </form>
@endsection