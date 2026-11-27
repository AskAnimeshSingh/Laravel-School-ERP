@extends('layouts.app')

@section('title', 'Edit '.$staff->employee_code)

@section('content')
    <x-page-hero title="Edit staff profile" :subtitle="$staff->employee_code.' · '.$staff->status" />

    <form method="POST" action="{{ route('staff.profiles.update', $staff) }}" class="erp-card max-w-2xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">First name</label>
                <input name="first_name" value="{{ old('first_name', $staff->first_name) }}" class="erp-input mt-1 w-full" required>
            </div>
            <div>
                <label class="text-sm font-medium">Middle name</label>
                <input name="middle_name" value="{{ old('middle_name', $staff->middle_name) }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Last name</label>
                <input name="last_name" value="{{ old('last_name', $staff->last_name) }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Designation</label>
                <input name="designation" value="{{ old('designation', $staff->designation) }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Department</label>
                <input name="department" value="{{ old('department', $staff->department) }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Phone</label>
                <input name="phone" value="{{ old('phone', $staff->phone) }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Email</label>
                <input name="email" type="email" value="{{ old('email', $staff->email) }}" class="erp-input mt-1 w-full">
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Address</label>
                <textarea name="address" class="erp-input mt-1 w-full" rows="2">{{ old('address', $staff->address) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Qualifications</label>
                <textarea name="qualifications" class="erp-input mt-1 w-full" rows="2">{{ old('qualifications', $staff->qualifications) }}</textarea>
            </div>
        </div>
        <div class="flex gap-2">
            <button class="erp-btn-primary">Save changes</button>
            <a href="{{ route('staff.profiles.show', $staff) }}" class="erp-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection