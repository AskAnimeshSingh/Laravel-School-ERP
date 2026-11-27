@extends('layouts.app')

@section('title', 'New Fee Plan')

@section('content')
    <x-page-hero title="New fee plan" subtitle="Class-wise fixed (compulsory) + optional heads · quarterly instalments">
        <x-slot:actions>
            <a href="{{ route('fees.plans.index') }}" class="erp-btn-secondary erp-btn-sm">All plans</a>
            <a href="{{ route('fees.estimate') }}" class="erp-btn-secondary erp-btn-sm">Preview estimate</a>
        </x-slot:actions>
    </x-page-hero>

    <p class="mb-4 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> marks mandatory fields. Leave optional heads at 0 if not charged for this class.</p>

    <div class="erp-card max-w-3xl p-5">
        <form method="POST" action="{{ route('fees.plans.store') }}" class="space-y-4">
            @csrf
            <div>
                <x-form.label :required="true">Class</x-form.label>
                <select name="school_class_id" class="erp-input" required>
                    <option value="">Select class</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('school_class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-form.label>Plan name</x-form.label>
                <input name="name" class="erp-input" value="{{ old('name', 'Session fee plan') }}">
            </div>

            <div>
                <h2 class="text-sm font-semibold text-slate-800">Fixed / compulsory fees</h2>
                <p class="text-xs text-slate-500">One-time heads go into the first instalment. Tuition is split across Apr / Aug / Dec.</p>
                <div class="mt-3 grid gap-3 md:grid-cols-2">
                    @foreach ($heads->where('is_optional', false) as $head)
                        <div>
                            <x-form.label>
                                {{ $head->name_en }}
                                @if ($head->is_one_time)
                                    <span class="text-xs font-normal text-slate-400">(one-time)</span>
                                @endif
                            </x-form.label>
                            <input name="amounts[{{ $head->id }}]" type="number" step="0.01" min="0" class="erp-input"
                                   value="{{ old('amounts.'.$head->id, $head->code === 'TUITION' ? '' : '0') }}"
                                   @if($head->code === 'TUITION') required @endif>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-slate-800">Non-fixed / optional fees</h2>
                <p class="text-xs text-slate-500">Quoted to parents during enquiry; billed only if opted at admission.</p>
                <div class="mt-3 grid gap-3 md:grid-cols-2">
                    @foreach ($heads->where('is_optional', true) as $head)
                        <div>
                            <x-form.label>{{ $head->name_en }}</x-form.label>
                            <input name="amounts[{{ $head->id }}]" type="number" step="0.01" min="0" class="erp-input"
                                   value="{{ old('amounts.'.$head->id, '0') }}">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <x-form.label :required="true">Late fee type</x-form.label>
                    <select name="late_fee_type" class="erp-input" required>
                        @foreach (['none' => 'None', 'fixed' => 'Fixed', 'per_day' => 'Per day'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('late_fee_type', 'none') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-form.label>Late fee amount</x-form.label>
                    <input name="late_fee_amount" type="number" step="0.01" class="erp-input" value="{{ old('late_fee_amount', 0) }}">
                </div>
                <div>
                    <x-form.label>Grace days</x-form.label>
                    <input name="grace_days" type="number" class="erp-input" value="{{ old('grace_days', 7) }}" min="0">
                </div>
                <div>
                    <x-form.label>Late fee cap (optional)</x-form.label>
                    <input name="late_fee_cap" type="number" step="0.01" class="erp-input" value="{{ old('late_fee_cap') }}">
                </div>
            </div>
            <button class="erp-btn-primary">Save draft plan</button>
        </form>
    </div>
@endsection
