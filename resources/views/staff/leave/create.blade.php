@extends('layouts.app')

@section('title', 'Apply leave')

@section('content')
    <x-page-hero title="Apply leave" />

    <form method="POST" action="{{ route('staff.leave.store') }}" class="erp-card max-w-xl space-y-4 p-6">
        @csrf
        <div>
            <label class="text-sm font-medium">Staff</label>
            <select name="staff_id" class="erp-input mt-1 w-full" required>
                @foreach ($staffList as $member)
                    <option value="{{ $member->id }}" @selected(old('staff_id', $ownStaff?->id) == $member->id)>{{ $member->fullName() }} ({{ $member->employee_code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium">Leave type</label>
            <select name="leave_type" class="erp-input mt-1 w-full">
                <option value="casual">Casual</option>
                <option value="sick">Sick</option>
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">From</label>
                <input name="starts_on" class="erp-input js-datepicker mt-1 w-full" required value="{{ old('starts_on') }}">
            </div>
            <div>
                <label class="text-sm font-medium">To</label>
                <input name="ends_on" class="erp-input js-datepicker mt-1 w-full" required value="{{ old('ends_on') }}">
            </div>
        </div>
        <div>
            <label class="text-sm font-medium">Reason</label>
            <textarea name="reason" class="erp-input mt-1 w-full" rows="3">{{ old('reason') }}</textarea>
        </div>
        <button class="erp-btn-primary">Submit</button>
    </form>
@endsection