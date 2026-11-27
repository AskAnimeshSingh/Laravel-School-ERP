@extends('layouts.app')

@section('title', 'New staff')

@section('content')
    <x-page-hero title="New staff" subtitle="Office draft record" />

    <form method="POST" action="{{ route('staff.profiles.store') }}" class="erp-card max-w-2xl space-y-4 p-6">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">First name</label>
                <input name="first_name" value="{{ old('first_name') }}" class="erp-input mt-1 w-full" required>
            </div>
            <div>
                <label class="text-sm font-medium">Last name</label>
                <input name="last_name" value="{{ old('last_name') }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Designation</label>
                <input name="designation" value="{{ old('designation') }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Department</label>
                <input name="department" value="{{ old('department', 'Academic') }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Phone</label>
                <input name="phone" value="{{ old('phone') }}" class="erp-input mt-1 w-full">
            </div>
            <div>
                <label class="text-sm font-medium">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" class="erp-input mt-1 w-full">
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Joining date</label>
                <input name="joining_date" type="text" class="erp-input js-datepicker mt-1 w-full" value="{{ old('joining_date') }}">
            </div>
        </div>
        <button class="erp-btn-primary">Save draft</button>
    </form>
@endsection