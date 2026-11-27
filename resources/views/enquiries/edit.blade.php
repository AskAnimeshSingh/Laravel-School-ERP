@extends('layouts.app')

@section('title', 'Edit '.$enquiry->enquiry_no)

@section('content')
    <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">Edit enquiry</h1>
    <p class="mb-6 text-sm text-slate-500">{{ $enquiry->enquiry_no }} · editable while new or under review</p>

    <form method="POST" action="{{ route('enquiries.update', $enquiry) }}" class="erp-card grid max-w-4xl gap-4 p-5 md:grid-cols-2">
        @csrf
        @method('PUT')
        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium">Student name</label>
            <input name="student_name" class="erp-input" value="{{ old('student_name', $enquiry->student_name) }}" required>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Date of birth</label>
            <input type="text" name="date_of_birth" class="erp-input js-datepicker" value="{{ old('date_of_birth', optional($enquiry->date_of_birth)->format('Y-m-d')) }}" placeholder="dd/mm/yyyy" autocomplete="off">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Gender</label>
            <select name="gender" class="erp-input">
                <option value="">Select</option>
                @foreach (['male','female','other'] as $g)
                    <option value="{{ $g }}" @selected(old('gender', $enquiry->gender) === $g)>{{ ucfirst($g) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Session</label>
            <select name="academic_session_id" class="erp-input" required>
                @foreach ($sessions as $session)
                    <option value="{{ $session->id }}" @selected(old('academic_session_id', $enquiry->academic_session_id) == $session->id)>{{ $session->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Seeking class</label>
            <select name="school_class_id" class="erp-input" required>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('school_class_id', $enquiry->school_class_id) == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Guardian name</label>
            <input name="guardian_name" class="erp-input" value="{{ old('guardian_name', $enquiry->guardian_name) }}" required>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Guardian mobile</label>
            <input name="guardian_mobile" class="erp-input" value="{{ old('guardian_mobile', $enquiry->guardian_mobile) }}" required>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Guardian email</label>
            <input type="email" name="guardian_email" class="erp-input" value="{{ old('guardian_email', $enquiry->guardian_email) }}">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Relation</label>
            <select name="guardian_relation" class="erp-input">
                @foreach (['father','mother','guardian'] as $rel)
                    <option value="{{ $rel }}" @selected(old('guardian_relation', $enquiry->guardian_relation) === $rel)>{{ ucfirst($rel) }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium">Address</label>
            <textarea name="address" class="erp-input" rows="2">{{ old('address', $enquiry->address) }}</textarea>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Previous school</label>
            <input name="previous_school" class="erp-input" value="{{ old('previous_school', $enquiry->previous_school) }}">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Source</label>
            <input name="source" class="erp-input" value="{{ old('source', $enquiry->source) }}">
        </div>
        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium">Notes</label>
            <textarea name="notes" class="erp-input" rows="2">{{ old('notes', $enquiry->notes) }}</textarea>
        </div>
        <div class="md:col-span-2 flex gap-2">
            <button class="erp-btn-primary">Save changes</button>
            <a href="{{ route('enquiries.show', $enquiry) }}" class="erp-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection