@extends('layouts.app')

@section('title', 'Change password')

@section('content')
    <x-page-hero title="Change password" :subtitle="auth()->user()->must_change_password ? 'Please set your own password to continue' : 'At least 8 characters with letters and numbers'" />

    <form method="POST" action="{{ route('password.update') }}" class="erp-card max-w-md space-y-3 p-5">
        @csrf @method('PUT')
        <label class="block text-sm">Current password<input type="password" name="current_password" class="erp-input mt-1 w-full" required autocomplete="current-password"></label>
        <label class="block text-sm">New password<input type="password" name="password" class="erp-input mt-1 w-full" required autocomplete="new-password" minlength="8"></label>
        <label class="block text-sm">New password again<input type="password" name="password_confirmation" class="erp-input mt-1 w-full" required autocomplete="new-password"></label>
        <button class="erp-btn-primary">Save password</button>
    </form>
@endsection
