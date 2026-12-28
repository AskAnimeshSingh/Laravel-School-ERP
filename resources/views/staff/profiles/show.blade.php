@extends('layouts.app')

@section('title', $staff->employee_code)

@section('content')
    <x-page-hero :title="$staff->fullName()" :subtitle="$staff->employee_code.' · '.$staff->status">
        <x-slot:actions>
            @if (in_array($staff->status, ['draft', 'appointed'], true) && (auth()->user()->hasPermission('staff.manage') || auth()->user()->isManagement()))
                <a href="{{ route('staff.profiles.edit', $staff) }}" class="erp-btn-secondary erp-btn-sm">Edit profile</a>
            @endif
            @if ($staff->status === 'appointed')
                <a href="{{ route('staff.salary.show', $staff) }}" class="erp-btn-secondary erp-btn-sm">Salary</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card mb-4 grid gap-4 p-6 sm:grid-cols-2">
        <div><span class="text-slate-500">Designation</span><div class="font-medium">{{ $staff->designation }}</div></div>
        <div><span class="text-slate-500">Department</span><div class="font-medium">{{ $staff->department }}</div></div>
        <div><span class="text-slate-500">Phone</span><div class="font-medium">{{ $staff->phone }}</div></div>
        <div><span class="text-slate-500">Email</span><div class="font-medium">{{ $staff->email }}</div></div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @if ($staff->status === 'draft' && (auth()->user()->hasPermission('staff.manage') || auth()->user()->isManagement()))
            <form method="POST" action="{{ route('staff.profiles.submit', $staff) }}">@csrf<button class="erp-btn-primary erp-btn-sm">Submit for verify</button></form>
        @endif
        @if ($staff->status === 'pending_verify' && (auth()->user()->hasPermission('staff.appoint.verify') || auth()->user()->isManagement()))
            <form method="POST" action="{{ route('staff.profiles.verify', $staff) }}">@csrf<button class="erp-btn-accent erp-btn-sm">Verify (principal)</button></form>
        @endif
        @if ($staff->status === 'pending_approval' && (auth()->user()->hasPermission('staff.appoint.approve') || auth()->user()->isManagement()))
            <form method="POST" action="{{ route('staff.profiles.approve', $staff) }}">@csrf<button class="erp-btn-primary erp-btn-sm">Appoint (management)</button></form>
        @endif
        @if (auth()->user()->hasPermission('staff.manage') || auth()->user()->isManagement())
            <form method="POST" action="{{ route('staff.profiles.archive', $staff) }}" onsubmit="return confirm('Archive?')">@csrf<button class="erp-btn-secondary erp-btn-sm">Archive</button></form>
        @endif
    </div>

    @if ($staff->approvalRequest)
        <div class="erp-card mb-4 p-4 text-sm">Approval: {{ $staff->approvalRequest->reference() }} · {{ $staff->approvalRequest->status }}</div>
    @endif

    @if (session('temporary_password'))
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="alert">
            Temporary password: <code class="select-all text-base font-bold">{{ session('temporary_password') }}</code> — shown once. It must be changed at first sign-in.
        </div>
    @endif

    @if ($staff->status === 'appointed')
        <div class="erp-card mb-4 p-6">
            <h2 class="mb-2 font-semibold">ERP sign-in</h2>
            @if ($staff->user)
                <p class="text-sm">{{ $staff->user->email }} · {{ $staff->user->is_active ? 'active' : 'inactive' }}
                    @can('users.manage') · <a class="underline" href="{{ route('users.edit', $staff->user) }}">Manage account</a> @endcan
                </p>
            @elseif (auth()->user()->hasPermission('users.manage'))
                <form method="POST" action="{{ route('staff.profiles.login', $staff) }}" class="flex flex-wrap gap-2">
                    @csrf
                    <input type="email" name="email" class="erp-input max-w-xs" value="{{ $staff->email }}" placeholder="E-mail to sign in with" required aria-label="E-mail">
                    <select name="role" class="erp-input max-w-[12rem]" required aria-label="Role">
                        @foreach (['teacher' => 'Teacher', 'office' => 'Office', 'accountant' => 'Accountant', 'principal' => 'Principal', 'it' => 'IT operator'] as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="erp-btn-primary erp-btn-sm">Create sign-in</button>
                </form>
            @else
                <p class="text-sm text-slate-500">No sign-in yet. Ask the IT operator or management to create one.</p>
            @endif
        </div>
    @endif

    <div class="erp-card p-6">
        <h2 class="mb-3 font-semibold">Documents</h2>
        @if (auth()->user()->hasPermission('staff.manage') || auth()->user()->isManagement())
            <form method="POST" action="{{ route('staff.profiles.documents.store', $staff) }}" enctype="multipart/form-data" class="mb-4 flex flex-wrap gap-2">
                @csrf
                <input name="doc_type" class="erp-input" placeholder="Type" required>
                <input name="title" class="erp-input" placeholder="Title">
                <input type="file" name="file" required>
                <button class="erp-btn-secondary erp-btn-sm">Upload</button>
            </form>
        @endif
        <ul class="space-y-2 text-sm">
            @foreach ($staff->documents as $doc)
                <li><a href="{{ asset($doc->path) }}" target="_blank" class="text-emerald-700">{{ $doc->title ?: $doc->doc_type }}</a></li>
            @endforeach
        </ul>
    </div>
@endsection