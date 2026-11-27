@extends('layouts.app')

@section('title', 'Fee Plans')

@section('content')
    <x-page-hero title="Fee Plans" subtitle="Draft → submit → publish after management approval">
        <x-slot:actions>
            <a href="{{ route('fees.plans.create') }}" class="erp-btn-accent erp-btn-sm">+ New plan</a>
            <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">Fee hub</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Plan', 'Class', 'Status', 'Late fee', '']">
        @forelse ($plans as $plan)
            <tr>
                <td>
                    <div class="font-semibold text-slate-900">{{ $plan->name }}</div>
                    <div class="text-xs text-slate-500">Session #{{ $plan->academic_session_id }}</div>
                </td>
                <td>{{ $plan->schoolClass?->name }}</td>
                <td><x-status-pill :status="$plan->status" /></td>
                <td class="text-sm text-slate-600">{{ ucfirst(str_replace('_', ' ', $plan->late_fee_type)) }}</td>
                <td class="text-right">
                    <div class="flex flex-wrap justify-end gap-1">
                        @if ($plan->isDraft())
                            <a href="{{ route('fees.plans.edit', $plan) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                            <form method="POST" action="{{ route('fees.plans.submit', $plan) }}" class="inline">
                                @csrf
                                <button class="erp-btn-primary erp-btn-sm">Submit for publish</button>
                            </form>
                            <form method="POST" action="{{ route('fees.plans.destroy', $plan) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="erp-btn-danger erp-btn-sm" data-confirm-archive data-confirm-title="Delete draft plan" data-confirm-body="This draft fee plan will be permanently removed.">Delete</button>
                            </form>
                        @elseif ($plan->status === 'pending_approval')
                            <span class="erp-btn-secondary erp-btn-sm opacity-70">Awaiting approval</span>
                        @elseif ($plan->status === 'published')
                            <span class="self-center text-xs text-slate-500">Published {{ optional($plan->published_at)->format('d M Y') }}</span>
                            <form method="POST" action="{{ route('fees.plans.archive', $plan) }}" class="inline">
                                @csrf
                                <button type="submit" class="erp-btn-secondary erp-btn-sm" data-confirm-archive data-confirm-title="Archive fee plan" data-confirm-body="Plan will be archived. Student invoices already created stay in history.">Archive</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $plan->status)) }}</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-10 text-center text-slate-500">No fee plans for this session yet.</td>
            </tr>
        @endforelse
        <x-slot:footer>{{ $plans->links() }}</x-slot:footer>
    </x-data-table>
@endsection