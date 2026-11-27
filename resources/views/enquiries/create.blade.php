@extends('layouts.app')

@section('title', 'New admission application')

@section('content')
    <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">Admission application wizard</h1>
    <p class="mb-2 text-sm text-slate-500">Module 02 · Step 1 of 6 — create admission enquiry (source + academic session).</p>
    <p class="mb-4 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> marks mandatory fields.</p>

    @include('enquiries._wizard_steps', ['step' => 1, 'enquiry' => null])

    <form method="POST" action="{{ route('enquiries.store') }}" class="erp-card max-w-3xl space-y-4 p-5">
        @csrf
        <div>
            <x-form.label :required="true">Enquiry source</x-form.label>
            <select name="source" class="erp-input" required>
                <option value="">Select source</option>
                @foreach (['walk-in','phone','referral','online'] as $src)
                    <option value="{{ $src }}" @selected(old('source') === $src)>{{ ucfirst($src) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label :required="true">Academic session</x-form.label>
            <select name="academic_session_id" class="erp-input" required>
                @foreach ($sessions as $session)
                    <option value="{{ $session->id }}" @selected(old('academic_session_id', optional($currentAcademicSession)->id) == $session->id)>{{ $session->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form.label>Initial notes</x-form.label>
            <textarea name="notes" class="erp-input" rows="4" placeholder="Walk-in timing, referral name, call summary…">{{ old('notes') }}</textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('enquiries.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Save &amp; continue →</button>
        </div>
    </form>
@endsection
