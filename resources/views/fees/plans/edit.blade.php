@extends('layouts.app')

@section('title', 'Edit fee plan')

@section('content')
    <x-page-hero title="Edit draft fee plan" :subtitle="$plan->schoolClass?->name.' · tuition instalments unchanged'">
        <x-slot:actions>
            <a href="{{ route('fees.plans.index') }}" class="erp-btn-secondary erp-btn-sm">All plans</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card max-w-2xl p-5">
        <form method="POST" action="{{ route('fees.plans.update', $plan) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="mb-1 block text-sm font-medium">Plan name</label>
                <input name="name" class="erp-input" value="{{ old('name', $plan->name) }}" required>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Late fee type</label>
                    <select name="late_fee_type" class="erp-input" required>
                        @foreach (['none' => 'None', 'fixed' => 'Fixed', 'per_day' => 'Per day'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('late_fee_type', $plan->late_fee_type) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Late fee amount</label>
                    <input name="late_fee_amount" type="number" step="0.01" class="erp-input" value="{{ old('late_fee_amount', $plan->late_fee_amount) }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Grace days</label>
                    <input name="grace_days" type="number" class="erp-input" value="{{ old('grace_days', $plan->grace_days) }}" min="0">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Late fee cap (optional)</label>
                    <input name="late_fee_cap" type="number" step="0.01" class="erp-input" value="{{ old('late_fee_cap', $plan->late_fee_cap) }}">
                </div>
            </div>
            <button class="erp-btn-primary">Save draft</button>
        </form>
    </div>
@endsection