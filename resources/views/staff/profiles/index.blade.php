@extends('layouts.app')

@section('title', 'Staff profiles')

@section('content')
    <x-page-hero title="Staff profiles" subtitle="Appointment pipeline">
        @if (auth()->user()->hasPermission('staff.manage') || auth()->user()->isManagement())
            <x-slot:actions>
                <a href="{{ route('staff.profiles.create') }}" class="erp-btn-primary erp-btn-sm">+ New</a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <form method="GET" class="erp-card mb-4 flex flex-wrap gap-2 p-4">
        <input name="q" value="{{ request('q') }}" class="erp-input" placeholder="Search name or code">
        <select name="status" class="erp-input">
            <option value="">All statuses</option>
            @foreach (['draft', 'pending_verify', 'pending_approval', 'appointed', 'archived'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <button class="erp-btn-secondary erp-btn-sm">Filter</button>
    </form>

    <div class="erp-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="p-3">Code</th>
                    <th class="p-3">Name</th>
                    <th class="p-3">Designation</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $member)
                    <tr class="border-t border-slate-100">
                        <td class="p-3"><a href="{{ route('staff.profiles.show', $member) }}" class="text-emerald-700 hover:underline">{{ $member->employee_code }}</a></td>
                        <td class="p-3">{{ $member->fullName() }}</td>
                        <td class="p-3">{{ $member->designation }}</td>
                        <td class="p-3">{{ $member->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">No staff yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $staff->links() }}</div>
@endsection