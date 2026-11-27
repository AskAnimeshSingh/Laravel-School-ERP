@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="erp-card p-8">
        <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">{{ $title }}</h1>
        <p class="mt-2 max-w-2xl text-slate-600">This module shell is ready. Full workflows arrive in later phases of the master plan. Navigation and permissions are already enforced.</p>
        <a href="{{ route('dashboard') }}" class="erp-btn-primary mt-6">Back to dashboard</a>
    </div>
@endsection
