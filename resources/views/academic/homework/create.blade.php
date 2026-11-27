@extends('layouts.app')

@section('title', 'New homework')

@section('content')
    <x-page-hero title="New homework">
        <x-slot:actions>
            <a href="{{ route('homework.index') }}" class="erp-btn-secondary erp-btn-sm">Back</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('homework.store') }}" enctype="multipart/form-data" class="erp-card max-w-2xl space-y-4 p-6">
        @csrf
        <div>
            <label class="erp-label">Title</label>
            <input name="title" class="erp-input" required value="{{ old('title') }}">
        </div>
        <div>
            <label class="erp-label">Class</label>
            <select name="school_class_id" class="erp-input" required>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="erp-label">Section (optional)</label>
            <select name="section_id" class="erp-input">
                <option value="">All sections</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
                @endforeach
            </select>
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
            <label class="erp-label">Due date</label>
            <input type="date" name="due_on" class="erp-input js-datepicker" required value="{{ old('due_on') }}">
        </div>
        <div>
            <label class="erp-label">Description</label>
            <textarea name="description" class="erp-input" rows="4">{{ old('description') }}</textarea>
        </div>
        <div>
            <label class="erp-label">Attachments</label>
            <input type="file" name="attachments[]" class="erp-input" multiple>
        </div>
        <button class="erp-btn-primary">Save draft</button>
    </form>
@endsection