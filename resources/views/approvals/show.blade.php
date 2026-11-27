@extends('layouts.app')

@section('title', $approval->reference())

@section('content')
    <x-page-hero :title="$approval->title" :subtitle="$approval->reference().' · '.str_replace('_', ' ', $approval->type)">
        <x-slot:actions>
            <a href="{{ route('approvals.index') }}" class="erp-btn-secondary erp-btn-sm">Inbox</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mb-4 grid gap-4 lg:grid-cols-3">
        <div class="erp-card p-5 lg:col-span-2">
            <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                <div><dt class="text-slate-500">Status</dt><dd class="font-semibold">{{ str_replace('_', ' ', $approval->status) }}</dd></div>
                <div><dt class="text-slate-500">Amount</dt><dd class="font-semibold">{{ $approval->amount ? \App\Support\Money::format($approval->amount) : '—' }}</dd></div>
                <div><dt class="text-slate-500">Requested by</dt><dd>{{ $approval->creator?->name }}</dd></div>
                <div><dt class="text-slate-500">Created</dt><dd>{{ $approval->created_at?->format('d M Y H:i') }}</dd></div>
            </dl>

            @if ($feePlan)
                <h3 class="mt-6 text-sm font-semibold text-slate-900">Fee plan snapshot</h3>
                <p class="mt-1 text-sm text-slate-600">Class {{ $feePlan->schoolClass?->name }} · {{ $feePlan->instalments->count() }} instalments</p>
                <ul class="mt-2 list-disc pl-5 text-sm text-slate-600">
                    @foreach ($feePlan->instalments as $inst)
                        <li>{{ $inst->name }} due {{ optional($inst->due_on)->format('d M Y') }}</li>
                    @endforeach
                </ul>
            @endif

            <h3 class="mt-6 text-sm font-semibold text-slate-900">Action log</h3>
            <ul class="mt-2 space-y-2 text-sm text-slate-600">
                @foreach ($approval->actions as $action)
                    <li>{{ $action->action }} by {{ $action->actor?->name }} · {{ $action->created_at?->format('d M Y H:i') }} @if($action->decision_note)— {{ $action->decision_note }}@endif</li>
                @endforeach
            </ul>
        </div>

        <div class="erp-card p-5">
            @if ($approval->isOpen())
                <form method="POST" action="{{ route('approvals.approve', $approval) }}" class="mb-4 space-y-2">
                    @csrf
                    <label class="text-sm font-medium">Approve</label>
                    <textarea name="note" class="erp-input" rows="2" placeholder="Optional note"></textarea>
                    <button class="erp-btn-primary w-full" data-confirm-archive data-confirm-title="Approve request?" data-confirm-body="This may publish fee structure or apply waiver.">Approve</button>
                </form>
                <form method="POST" action="{{ route('approvals.reject', $approval) }}" class="space-y-2">
                    @csrf
                    <label class="text-sm font-medium">Reject</label>
                    <textarea name="note" class="erp-input" rows="2" placeholder="Reason"></textarea>
                    <button class="erp-btn-danger w-full">Reject</button>
                </form>
            @else
                <p class="text-sm text-slate-500">This request is closed.</p>
            @endif
        </div>
    </div>
@endsection