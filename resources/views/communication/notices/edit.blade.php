@extends('layouts.app')

@section('title', 'Edit notice')

@section('content')
    <x-page-hero title="Edit notice draft" subtitle="Draft until published" />

    <form method="POST" action="{{ route('communication.notices.update', $notice) }}" class="erp-card max-w-3xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <label class="block text-sm font-medium">Title (EN)
            <input name="title" class="erp-input mt-1 w-full" required value="{{ old('title', $notice->title) }}">
        </label>
        <label class="block text-sm font-medium">Title (HI)
            <input name="title_hi" class="erp-input mt-1 w-full" value="{{ old('title_hi', $notice->title_hi) }}">
        </label>
        <label class="block text-sm font-medium">Body (EN)
            <textarea name="body" rows="6" class="erp-input mt-1 w-full" required>{{ old('body', $notice->body) }}</textarea>
        </label>
        <label class="block text-sm font-medium">Body (HI)
            <textarea name="body_hi" rows="4" class="erp-input mt-1 w-full">{{ old('body_hi', $notice->body_hi) }}</textarea>
        </label>
        <label class="block text-sm font-medium">Audience
            <select name="audience" class="erp-input mt-1 w-full">
                @foreach (['all', 'staff', 'parents', 'students'] as $audience)
                    <option value="{{ $audience }}" @selected(old('audience', $notice->audience) === $audience)>{{ ucfirst($audience) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Expires on
            <input type="text" name="expires_at" class="erp-input mt-1 js-datepicker" value="{{ old('expires_at', optional($notice->expires_at)->format('Y-m-d')) }}">
        </label>
        <div class="flex gap-2">
            <button class="erp-btn-primary">Save draft</button>
            <a href="{{ route('communication.notices.index') }}" class="erp-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection