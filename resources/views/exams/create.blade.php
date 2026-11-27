@extends('layouts.app')

@section('title', 'New examination')

@section('content')
    <x-page-hero title="New examination" subtitle="Session #{{ $sessionId }}">
        <x-slot:actions>
            <a href="{{ route('exams.index') }}" class="erp-btn-secondary erp-btn-sm">Back</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('exams.store') }}" class="erp-card max-w-2xl space-y-4 p-6">
        @csrf
        <div>
            <label class="erp-label">Name</label>
            <input name="name" class="erp-input" value="{{ old('name') }}" required>
        </div>
        <div>
            <label class="erp-label">Hindi name</label>
            <input name="name_hi" class="erp-input" value="{{ old('name_hi') }}">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="erp-label">Starts on</label>
                <input type="date" name="starts_on" class="erp-input js-datepicker" value="{{ old('starts_on') }}">
            </div>
            <div>
                <label class="erp-label">Ends on</label>
                <input type="date" name="ends_on" class="erp-input js-datepicker" value="{{ old('ends_on') }}">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="uses_descriptive_grades" value="1" @checked(old('uses_descriptive_grades'))>
            Descriptive grades (Nursery)
        </label>
        <button class="erp-btn-primary">Create draft</button>
    </form>
@endsection