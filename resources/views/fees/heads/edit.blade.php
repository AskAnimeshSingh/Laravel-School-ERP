@extends('layouts.app')

@section('title', 'Edit '.$head->code)

@section('content')
    <x-page-hero :title="'Edit '.$head->code" subtitle="Code cannot be changed">
        <x-slot:actions>
            <a href="{{ route('fees.heads.index') }}" class="erp-btn-secondary erp-btn-sm">All heads</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('fees.heads.update', $head) }}" class="erp-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <div>
            <label class="mb-1 block text-sm font-medium">Name (English)</label>
            <input name="name_en" class="erp-input" value="{{ old('name_en', $head->name_en) }}" required>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Name (Hindi)</label>
            <input name="name_hi" class="erp-input" value="{{ old('name_hi', $head->name_hi) }}">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Sort order</label>
            <input name="sort_order" type="number" class="erp-input" value="{{ old('sort_order', $head->sort_order) }}">
        </div>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $head->is_active))>
            Active
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="hidden" name="is_one_time" value="0">
            <input type="checkbox" name="is_one_time" value="1" @checked(old('is_one_time', $head->is_one_time))>
            One-time (admission / caution)
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="hidden" name="is_optional" value="0">
            <input type="checkbox" name="is_optional" value="1" @checked(old('is_optional', $head->is_optional))>
            Optional / non-fixed
        </label>
        <button class="erp-btn-primary">Save head</button>
    </form>
@endsection