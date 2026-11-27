@extends('layouts.app')

@section('title', 'Edit template')

@section('content')
    <x-page-hero title="Edit template" :subtitle="$template->event_key.' · '.$template->channel" />

    <form method="POST" action="{{ route('communication.templates.update', $template) }}" class="erp-card max-w-3xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <label class="block text-sm font-medium text-slate-700">
            Subject
            <input type="text" name="subject" class="erp-input mt-1 w-full" value="{{ old('subject', $template->subject) }}">
        </label>
        <label class="block text-sm font-medium text-slate-700">
            Body
            <textarea name="body" rows="8" class="erp-input mt-1 w-full" required>{{ old('body', $template->body) }}</textarea>
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $template->is_active))>
            Active
        </label>
        <div class="flex gap-2">
            <button class="erp-btn-primary">Save</button>
            <a href="{{ route('communication.templates.index') }}" class="erp-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection