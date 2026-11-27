@extends('layouts.app')

@section('title', 'Activity monitor')

@section('content')
    <x-page-hero title="Activity monitor" subtitle="Audit trail across modules" />

    <form method="GET" class="erp-card mb-4 grid gap-3 p-4 md:grid-cols-4">
        <select name="module" class="erp-input">
            <option value="">All modules</option>
            @foreach ($modules as $mod)
                <option value="{{ $mod }}" @selected(($filters['module'] ?? '') === $mod)>{{ $mod }}</option>
            @endforeach
        </select>
        <select name="user_id" class="erp-input">
            <option value="">All users</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
        <input type="date" name="from" class="erp-input js-datepicker" value="{{ $filters['from'] ?? '' }}">
        <input type="date" name="to" class="erp-input js-datepicker" value="{{ $filters['to'] ?? '' }}">
        <button class="erp-btn-secondary md:col-span-4">Apply filters</button>
    </form>

    <div class="erp-card overflow-x-auto">
        <table class="erp-table w-full text-sm">
            <thead>
                <tr>
                    <th>When</th>
                    <th>User</th>
                    <th>Module</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ optional($log->created_at)->format('d-m-Y H:i') }}</td>
                        <td>{{ $log->user?->name ?? '—' }}</td>
                        <td>{{ $log->module }}</td>
                        <td>{{ $log->action }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection