@extends('layouts.app')

@section('title', 'Academic Sessions')

@section('content')
    <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">Academic Sessions</h1>
    <p class="mb-6 text-sm text-slate-500">Create and activate sessions. Previous sessions stay readable.</p>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="erp-card p-4">
            <h2 class="font-semibold">New session</h2>
            <form method="POST" action="{{ route('academic.sessions.store') }}" class="mt-3 space-y-3">
                @csrf
                <input name="name" class="erp-input" placeholder="2026-27" required>
                <input name="name_hi" class="erp-input" placeholder="Hindi label">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="starts_on" class="erp-input js-datepicker" placeholder="dd/mm/yyyy" autocomplete="off" required>
                    <input type="text" name="ends_on" class="erp-input js-datepicker" placeholder="dd/mm/yyyy" autocomplete="off" required>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_current" value="1"> Set as current</label>
                <button class="erp-btn-primary">Create session</button>
            </form>
        </section>

        <section class="erp-card p-4">
            <h2 class="mb-3 font-semibold">All sessions</h2>
            <div class="space-y-2">
                @foreach ($sessions as $session)
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2">
                        <div>
                            <div class="font-medium">{{ $session->name }} @if($session->is_current)<span class="text-xs text-emerald-700">CURRENT</span>@endif</div>
                            <div class="text-xs text-slate-500">{{ $session->starts_on->format('d-m-Y') }} → {{ $session->ends_on->format('d-m-Y') }}</div>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            @if ($session->closed_at)
                                <span class="text-xs font-semibold text-rose-600">CLOSED</span>
                                @if (auth()->user()->isManagement())
                                    <form method="POST" action="{{ route('academic.sessions.reopen', $session) }}" class="flex gap-1">
                                        @csrf
                                        <input name="reason" class="erp-input max-w-[140px] text-xs" placeholder="Reason to reopen" required>
                                        <button class="erp-btn-secondary erp-btn-sm">Reopen</button>
                                    </form>
                                @endif
                            @elseif (! $session->is_current)
                                <form method="POST" action="{{ route('academic.sessions.current', $session) }}">
                                    @csrf
                                    <button class="erp-btn-secondary erp-btn-sm">Make current</button>
                                </form>
                                @if (auth()->user()->isManagement() || auth()->user()->hasRole('principal'))
                                    <form method="POST" action="{{ route('academic.sessions.close', $session) }}">
                                        @csrf
                                        <button class="erp-btn-danger erp-btn-sm" data-confirm-archive data-confirm-title="Close this session?" data-confirm-body="Attendance and marks for it become read-only.">Close</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $sessions->links() }}</div>
        </section>
    </div>
@endsection
