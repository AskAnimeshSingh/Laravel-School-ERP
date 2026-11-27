@extends('layouts.app')

@section('title', 'New Purchase')

@section('content')
    <x-page-hero title="Purchase request" subtitle="Save as draft with optional quotation">
        <x-slot:actions>
            <a href="{{ route('accounts.purchases.index') }}" class="erp-btn-secondary erp-btn-sm">All</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card max-w-xl p-5">
        <form method="POST" action="{{ route('accounts.purchases.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input name="title" class="erp-input" placeholder="Title" value="{{ old('title') }}" required>
            <textarea name="description" class="erp-input" rows="2" placeholder="Description">{{ old('description') }}</textarea>
            <input name="estimated_amount" type="number" step="0.01" class="erp-input" placeholder="Estimated amount" value="{{ old('estimated_amount') }}">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_emergency" value="1"> Emergency purchase</label>
            <select name="vendor_id" class="erp-input">
                <option value="">Vendor (optional)</option>
                @foreach ($vendors as $vendor)
                    <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                @endforeach
            </select>
            <input name="quote_amount" type="number" step="0.01" class="erp-input" placeholder="First quote amount">
            <input name="quote" type="file" class="erp-input">
            <button class="erp-btn-primary">Save draft</button>
        </form>
    </div>
@endsection