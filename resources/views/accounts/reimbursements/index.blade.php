@extends('layouts.app')

@section('title', 'Reimbursements')

@section('content')
    <x-page-hero title="Reimbursements" subtitle="Staff expense claims">
        <x-slot:actions>
            @can('accounts.view')<a href="{{ route('accounts.index') }}" class="erp-btn-secondary erp-btn-sm">Accounts</a>@endcan
            <a href="{{ route('accounts.reimbursements.create') }}" class="erp-btn-primary erp-btn-sm">+ Claim</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Claimant</th>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Bill / payment</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($reimbursements as $item)
                    <tr>
                        <td class="px-4 py-3">{{ $item->claimant?->name }}</td>
                        <td class="px-4 py-3">{{ $item->title }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($item->amount) }}</td>
                        <td class="px-4 py-3"><x-status-pill :status="$item->status" /></td>
                        <td class="px-4 py-3">
                            @if ($item->bill_path)<a class="underline" href="{{ asset($item->bill_path) }}" target="_blank" rel="noopener">Bill</a>@endif
                            @if ($item->status === 'approved' && auth()->user()->hasPermission('accounts.expense.manage'))
                                <form method="POST" action="{{ route('accounts.reimbursements.pay', $item) }}" class="mt-1 flex gap-1">
                                    @csrf
                                    <input name="payment_reference" class="erp-input max-w-[9rem] text-xs" placeholder="Payment ref." required>
                                    <button class="erp-btn-primary erp-btn-sm">Pay</button>
                                </form>
                            @elseif ($item->voucher_no)
                                <span class="font-mono text-xs">{{ $item->voucher_no }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reimbursements->links() }}</div>
@endsection