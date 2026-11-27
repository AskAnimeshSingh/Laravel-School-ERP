@extends('layouts.app')

@section('title', 'New Import')

@section('content')
    <x-page-hero title="Upload CSV" subtitle="Choose module and file — validation runs automatically">
        <x-slot:actions>
            <a href="{{ route('imports.index') }}" class="erp-btn-secondary erp-btn-sm">Back</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="erp-card max-w-xl space-y-4 p-6">
        @csrf
        <label class="block text-sm font-semibold text-slate-700">
            Module
            <select name="module" class="erp-input mt-1 w-full" required>
                @foreach ($modules as $mod)
                    <option value="{{ $mod }}" @selected(old('module', $selectedModule) === $mod)>{{ str_replace('_', ' ', $mod) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold text-slate-700">
            CSV file
            <input type="file" name="file" accept=".csv,text/csv" class="erp-input mt-1 w-full" required>
        </label>
        <div class="text-xs text-slate-500">
            Download templates:
            @foreach ($modules as $mod)
                <a href="{{ route('imports.template', $mod) }}" class="text-violet-700 underline">{{ $mod }}</a>@if (! $loop->last), @endif
            @endforeach
        </div>
        <button class="erp-btn-primary">Upload &amp; validate</button>
    </form>
@endsection