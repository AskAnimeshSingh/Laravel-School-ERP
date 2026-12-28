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
            @php
                $status = $approval->status;
                $mine = (int) $approval->created_by === (int) auth()->id();
                $deciding = in_array($status, ['pending', 'pending_verify', 'pending_recommend', 'pending_approval', 'pending_second_approval'], true);
                $reason = $approval->payload['reason'] ?? $approval->subject?->reason ?? $approval->subject?->notes ?? $approval->subject?->description;
                $attachment = $approval->subject?->bill_path ?? $approval->subject?->document_path ?? null;
            @endphp

            @if ($reason)
                <p class="mb-3 text-sm"><span class="block text-slate-500">Reason</span>{{ $reason }}</p>
            @endif
            @if ($attachment)
                <p class="mb-3 text-sm"><a class="underline" href="{{ asset($attachment) }}" target="_blank" rel="noopener">View attached document</a></p>
            @endif

            @if ($deciding && ! $mine)
                <form method="POST" action="{{ route('approvals.approve', $approval) }}" class="mb-4 space-y-2">
                    @csrf
                    <label class="text-sm font-medium" for="approve-note">{{ $status === 'pending_verify' ? 'Verify' : ($status === 'pending_recommend' ? 'Recommend' : 'Approve') }}</label>
                    <textarea id="approve-note" name="note" class="erp-input" rows="2" placeholder="Optional note"></textarea>
                    <button class="erp-btn-primary w-full" data-confirm-archive data-confirm-title="Confirm decision?" data-confirm-body="This is recorded against your name.">{{ $status === 'pending_verify' ? 'Verify' : ($status === 'pending_recommend' ? 'Recommend' : 'Approve') }}</button>
                </form>
                <form method="POST" action="{{ route('approvals.reject', $approval) }}" class="space-y-2">
                    @csrf
                    <label class="text-sm font-medium" for="reject-note">Reject or return</label>
                    <textarea id="reject-note" name="note" class="erp-input" rows="2" placeholder="Reason"></textarea>
                    <button class="erp-btn-danger w-full">Reject</button>
                    @if ($status !== 'pending_second_approval')
                        <button class="erp-btn-secondary w-full" formaction="{{ route('approvals.return', $approval) }}">Return for correction</button>
                    @endif
                </form>
            @elseif ($status === 'returned' && $mine)
                <form method="POST" action="{{ route('approvals.resubmit', $approval) }}" class="space-y-2">
                    @csrf
                    <label class="text-sm font-medium" for="resubmit-note">What was corrected?</label>
                    <textarea id="resubmit-note" name="note" class="erp-input" rows="2" required></textarea>
                    <button class="erp-btn-primary w-full">Send again</button>
                </form>
            @elseif ($status === 'pending_execution')
                <p class="text-sm text-slate-600">Approved. Waiting for accounts to carry it out.</p>
                @if ($approval->type === 'refund' && $approval->subject_id)
                    <a href="{{ route('accounts.refunds.show', $approval->subject_id) }}" class="erp-btn-primary erp-btn-sm mt-3">Open refund</a>
                @endif
            @elseif ($deciding)
                <p class="text-sm text-slate-500">Waiting for someone else to decide. You cannot approve your own request.</p>
            @elseif ($status === 'returned')
                <p class="text-sm text-slate-500">Returned to the requester for correction.</p>
            @else
                <p class="text-sm text-slate-500">This request is closed.</p>
            @endif

            @if (($deciding || $status === 'returned') && ($mine || auth()->user()->isManagement()))
                <form method="POST" action="{{ route('approvals.cancel', $approval) }}" class="mt-4 border-t border-slate-100 pt-4">
                    @csrf
                    <button class="erp-btn-secondary erp-btn-sm w-full">Cancel request</button>
                </form>
            @endif
        </div>
    </div>
@endsection
