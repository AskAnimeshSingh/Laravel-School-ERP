@extends('layouts.app')

@section('title', 'Raise complaint')

@section('content')
    <x-page-hero title="Raise complaint" />

    <form method="POST" action="{{ route('communication.complaints.store') }}" class="erp-card max-w-2xl space-y-4 p-6">
        @csrf
        <label class="block text-sm font-medium">Subject
            <input name="subject" class="erp-input mt-1 w-full" required value="{{ old('subject') }}">
        </label>
        <label class="block text-sm font-medium">Category
            <select name="category" class="erp-input mt-1 w-full">
                @foreach (['general', 'fees', 'transport', 'academic', 'staff'] as $cat)
                    <option value="{{ $cat }}" @selected(old('category', 'general') === $cat)>{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Details
            <textarea name="body" rows="6" class="erp-input mt-1 w-full" required>{{ old('body') }}</textarea>
        </label>
        <button class="erp-btn-primary">Submit</button>
    </form>
@endsection