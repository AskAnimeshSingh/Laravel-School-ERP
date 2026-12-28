@extends('layouts.app')

@section('title', 'Salary — '.$staff->fullName())

@section('content')
    <x-page-hero :title="'Salary: '.$staff->fullName()" :subtitle="$staff->employee_code" />

    @if ($staff->activeSalaryStructure)
        <div class="erp-card mb-4 p-4 text-sm">
            Active: gross ₹{{ $staff->activeSalaryStructure->gross }} · net ₹{{ $staff->activeSalaryStructure->net }}
        </div>
    @endif

    @if (auth()->user()->isManagement())
    <form method="POST" action="{{ route('staff.salary.structure.update', $staff) }}" class="erp-card mb-4 max-w-xl space-y-3 p-6">
        @csrf
        <h2 class="font-semibold">Set structure</h2>
        @foreach (['basic', 'hra', 'allowances', 'deductions'] as $field)
            <div>
                <label class="text-sm">{{ ucfirst($field) }}</label>
                <input name="{{ $field }}" type="number" step="0.01" class="erp-input mt-1 w-full" value="{{ old($field, $staff->activeSalaryStructure?->$field ?? 0) }}" @if ($field === 'basic') required @endif>
            </div>
        @endforeach
        <button class="erp-btn-primary erp-btn-sm">Save</button>
    </form>
    @endif

    <form method="POST" action="{{ route('staff.salary.revision.request', $staff) }}" class="erp-card max-w-xl space-y-3 p-6">
        @csrf
        <h2 class="font-semibold">Request revision (management approval)</h2>
        @foreach (['basic', 'hra', 'allowances', 'deductions'] as $field)
            <div>
                <label class="text-sm">{{ ucfirst($field) }}</label>
                <input name="{{ $field }}" type="number" step="0.01" class="erp-input mt-1 w-full" value="{{ old($field, $staff->activeSalaryStructure?->$field ?? 0) }}" @if ($field === 'basic') required @endif>
            </div>
        @endforeach
        <div>
            <label class="text-sm">Effective from</label>
            <input name="effective_from" class="erp-input js-datepicker mt-1 w-full" required>
        </div>
        <textarea name="reason" class="erp-input w-full" rows="2" placeholder="Reason"></textarea>
        <button class="erp-btn-secondary erp-btn-sm">Request revision</button>
    </form>
@endsection