@extends('layouts.app')

@section('title', 'Issue certificate')

@section('content')
    <x-page-hero title="Issue certificate" subtitle="Select student and certificate type" />

    <form method="POST" action="{{ route('certificates.store') }}" class="erp-card max-w-xl space-y-4 p-6">
        @csrf
        <p class="text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> marks mandatory fields.</p>
        <div>
            <x-form.label :required="true">Student</x-form.label>
            <select name="student_id" class="erp-input" required>
                <option value="">Select student</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}" @selected(old('student_id', $selectedStudentId) == $student->id)>
                        {{ $student->fullName() }} — {{ $student->admission_no }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label :required="true">Type</x-form.label>
            <select name="type" class="erp-input" required>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected(old('type', $selectedType) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label>Purpose (optional)</x-form.label>
            <input type="text" name="purpose" class="erp-input" value="{{ old('purpose') }}" maxlength="500">
        </div>
        <button class="erp-btn-primary">Issue certificate</button>
    </form>
@endsection