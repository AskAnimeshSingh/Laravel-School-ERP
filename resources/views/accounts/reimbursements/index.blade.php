@extends('layouts.app')

@section('title', 'Reimbursements')

@section('content')
    <x-page-hero title="Reimbursements" subtitle="Staff expense claims">
        <x-slot:actions>
            <a href="{{ route('accounts.index') }}" class="erp-btn-secondary erp-btn-sm">Accounts</a>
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
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($reimbursements as $item)
                    <tr>
                        <td class="px-4 py-3">{{ $item->claimant?->name }}</td>
                        <td class="px-4 py-3">{{ $item->title }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($item->amount) }}</td>
                        <td class="px-4 py-3">{{ $item->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reimbursements->links() }}</div>
@endsection