@extends('layouts.app')

@section('title', 'New notice')

@section('content')
    <x-page-hero title="Create notice" subtitle="Draft until published" />

    <form method="POST" action="{{ route('communication.notices.store') }}" class="erp-card max-w-3xl space-y-4 p-6">
        @csrf
        <label class="block text-sm font-medium">Title (EN)
            <input name="title" class="erp-input mt-1 w-full" required value="{{ old('title') }}">
        </label>
        <label class="block text-sm font-medium">Title (HI)
            <input name="title_hi" class="erp-input mt-1 w-full" value="{{ old('title_hi') }}">
        </label>
        <label class="block text-sm font-medium">Body (EN)
            <textarea name="body" rows="6" class="erp-input mt-1 w-full" required>{{ old('body') }}</textarea>
        </label>
        <label class="block text-sm font-medium">Body (HI)
            <textarea name="body_hi" rows="4" class="erp-input mt-1 w-full">{{ old('body_hi') }}</textarea>
        </label>
        <label class="block text-sm font-medium">Audience
            <select name="audience" class="erp-input mt-1 w-full">
                @foreach (['all', 'staff', 'parents', 'students'] as $audience)
                    <option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Expires on
            <input type="date" name="expires_at" class="erp-input mt-1 js-datepicker" value="{{ old('expires_at') }}">
        </label>
        <button class="erp-btn-primary">Save draft</button>
    </form>
@endsection