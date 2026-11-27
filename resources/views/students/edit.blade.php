@extends('layouts.app')

@section('title', 'Edit '.$student->admission_no)

@section('content')
    <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">Edit student</h1>
    <p class="mb-2 text-sm text-slate-500">{{ $student->admission_no }} · routine corrections only. Sensitive fields need a correction request.</p>
    <p class="mb-6 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> marks mandatory fields.</p>

    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Admission number, date of birth, Aadhaar last-4 and identity name changes require a
        <a class="font-semibold underline" href="{{ route('students.show', ['student' => $student, 'tab' => 'corrections']) }}">sensitive correction request</a>
        with reason and optional supporting document.
    </div>

    <form method="POST" action="{{ route('students.update', $student) }}" enctype="multipart/form-data" class="erp-card grid max-w-4xl gap-3 p-5 md:grid-cols-2">
        @csrf
        @method('PUT')

        <div>
            <x-form.label>Admission number</x-form.label>
            <input class="erp-input bg-slate-50" value="{{ $student->admission_no }}" disabled>
        </div>
        <div>
            <x-form.label>Date of birth</x-form.label>
            <input class="erp-input bg-slate-50" value="{{ optional($student->date_of_birth)->format('d/m/Y') }}" disabled>
        </div>
        <div>
            <x-form.label>First name (identity)</x-form.label>
            <input class="erp-input bg-slate-50" value="{{ $student->first_name }}" disabled>
        </div>
        <div>
            <x-form.label>Last name (identity)</x-form.label>
            <input class="erp-input bg-slate-50" value="{{ $student->last_name }}" disabled>
        </div>
        <div>
            <x-form.label>Middle name</x-form.label>
            <input name="middle_name" class="erp-input" value="{{ old('middle_name', $student->middle_name) }}">
        </div>
        <div>
            <x-form.label>Gender</x-form.label>
            <select name="gender" class="erp-input">
                <option value="">Select</option>
                @foreach (['male','female','other'] as $g)
                    <option value="{{ $g }}" @selected(old('gender', $student->gender) === $g)>{{ ucfirst($g) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label :required="true">Session</x-form.label>
            <select name="academic_session_id" class="erp-input" required>
                @foreach ($sessions as $session)
                    <option value="{{ $session->id }}" @selected(old('academic_session_id', $student->academic_session_id) == $session->id)>{{ $session->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label :required="true">Class</x-form.label>
            <select name="school_class_id" class="erp-input" required>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('school_class_id', $student->school_class_id) == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label>Section</x-form.label>
            <select name="section_id" class="erp-input">
                <option value="">—</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" @selected(old('section_id', $student->section_id) == $section->id)>{{ $section->schoolClass?->name }}-{{ $section->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <x-form.label>Address</x-form.label>
            <textarea name="address_line" class="erp-input" rows="2">{{ old('address_line', $student->address_line) }}</textarea>
        </div>
        <div>
            <x-form.label>Photo</x-form.label>
            <input type="file" name="photo" accept="image/*" class="erp-input">
        </div>
        <div>
            <x-form.label>Blood group</x-form.label>
            <input name="blood_group" class="erp-input" value="{{ old('blood_group', $student->blood_group) }}">
        </div>
        <div>
            <x-form.label>Religion</x-form.label>
            <input name="religion" class="erp-input" value="{{ old('religion', $student->religion) }}">
        </div>
        <div>
            <x-form.label>Category</x-form.label>
            <input name="category" class="erp-input" value="{{ old('category', $student->category) }}">
        </div>
        <div>
            <x-form.label>Village / city</x-form.label>
            <input name="village_city" class="erp-input" value="{{ old('village_city', $student->village_city) }}">
        </div>
        <div>
            <x-form.label>District</x-form.label>
            <input name="district" class="erp-input" value="{{ old('district', $student->district) }}">
        </div>
        <div>
            <x-form.label>State</x-form.label>
            <input name="state" class="erp-input" value="{{ old('state', $student->state) }}">
        </div>
        <div>
            <x-form.label>Pincode</x-form.label>
            <input name="pincode" class="erp-input" value="{{ old('pincode', $student->pincode) }}">
        </div>
        <div>
            <x-form.label>Previous school</x-form.label>
            <input name="previous_school" class="erp-input" value="{{ old('previous_school', $student->previous_school) }}">
        </div>
        <div class="md:col-span-2">
            <x-form.label>Notes</x-form.label>
            <textarea name="notes" class="erp-input" rows="2">{{ old('notes', $student->notes) }}</textarea>
        </div>

        <h2 class="md:col-span-2 pt-2 text-sm font-semibold text-slate-700">Parent / guardian</h2>
        <div>
            <x-form.label :required="true">Guardian name</x-form.label>
            <input name="guardian_name" class="erp-input" value="{{ old('guardian_name', $primaryGuardian?->name) }}" required>
        </div>
        <div>
            <x-form.label :required="true">Guardian mobile</x-form.label>
            <input name="guardian_mobile" class="erp-input" value="{{ old('guardian_mobile', $primaryGuardian?->mobile) }}" required>
        </div>
        <div class="md:col-span-2">
            <x-form.label>Guardian email</x-form.label>
            <input type="email" name="guardian_email" class="erp-input" value="{{ old('guardian_email', $primaryGuardian?->email) }}">
        </div>

        <h2 class="md:col-span-2 pt-2 text-sm font-semibold text-slate-700">Emergency contact</h2>
        <div>
            <x-form.label>Name</x-form.label>
            <input name="emergency_contact_name" class="erp-input" value="{{ old('emergency_contact_name', $student->emergency_contact_name) }}">
        </div>
        <div>
            <x-form.label>Mobile</x-form.label>
            <input name="emergency_contact_mobile" class="erp-input" value="{{ old('emergency_contact_mobile', $student->emergency_contact_mobile) }}">
        </div>
        <div class="md:col-span-2">
            <x-form.label>Relation</x-form.label>
            <input name="emergency_contact_relation" class="erp-input" value="{{ old('emergency_contact_relation', $student->emergency_contact_relation) }}">
        </div>

        <div class="md:col-span-2 flex gap-2">
            <button class="erp-btn-primary">Save changes</button>
            <a href="{{ route('students.show', $student) }}" class="erp-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
