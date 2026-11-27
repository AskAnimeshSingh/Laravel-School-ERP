@extends('layouts.app')

@section('title', 'Fee estimate')

@section('content')
    <x-page-hero title="Admission fee estimate" subtitle="Show parents whole-year fixed vs optional fees before admission">
        <x-slot:actions>
            <a href="{{ route('fees.plans.index') }}" class="erp-btn-secondary erp-btn-sm">Fee plans</a>
            <a href="{{ route('enquiries.create') }}" class="erp-btn-accent erp-btn-sm">Start enquiry</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="GET" class="erp-card mb-4 grid gap-3 p-4 md:grid-cols-3">
        <div>
            <x-form.label :required="true">Academic session</x-form.label>
            <select name="academic_session_id" class="erp-input" required>
                @foreach ($sessions as $session)
                    <option value="{{ $session->id }}" @selected($sessionId == $session->id)>{{ $session->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label :required="true">Class</x-form.label>
            <select name="school_class_id" class="erp-input" required>
                <option value="">Select class</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button class="erp-btn-primary w-full">Show estimate</button>
        </div>
    </form>

    <x-fee-estimate-card :estimate="$estimate" />
@endsection
