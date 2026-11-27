@extends('layouts.app')

@section('title', 'Refunds')

@section('content')
    <x-page-hero title="Refunds" subtitle="Fee payment refunds">
        <x-slot:actions>
            <a href="{{ route('accounts.index') }}" class="erp-btn-secondary erp-btn-sm">Accounts hub</a>
            <a href="{{ route('accounts.refunds.create') }}" class="erp-btn-primary erp-btn-sm">+ New</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($refunds as $refund)
                    <tr>
                        <td class="px-4 py-3">{{ $refund->student?->fullName() }}</td>
                        <td class="px-4 py-3">{{ $refund->type }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($refund->amount) }}</td>
                        <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $refund->status }}</span></td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('accounts.refunds.show', $refund) }}" class="text-sky-600 hover:underline">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No refunds yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $refunds->links() }}</div>
@endsection