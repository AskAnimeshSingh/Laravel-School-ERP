@extends('layouts.app')

@section('title', 'Purchases')

@section('content')
    <x-page-hero title="Purchase requests" subtitle="Draft → approval → PO">
        <x-slot:actions>
            <a href="{{ route('accounts.index') }}" class="erp-btn-secondary erp-btn-sm">Accounts</a>
            <a href="{{ route('accounts.vendors.index') }}" class="erp-btn-secondary erp-btn-sm">Vendors</a>
            <a href="{{ route('accounts.purchases.create') }}" class="erp-btn-primary erp-btn-sm">+ New</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">PO</th>
                    <th></th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($purchases as $purchase)
                    <tr>
                        <td class="px-4 py-3">{{ $purchase->title }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($purchase->estimated_amount) }}</td>
                        <td class="px-4 py-3">{{ $purchase->status }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $purchase->po_number ?? '—' }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('accounts.purchases.show', $purchase) }}" class="text-sky-600">View</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $purchases->links() }}</div>
@endsection