@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
    <x-page-hero title="Expenses" subtitle="Operational spending">
        <x-slot:actions>
            <a href="{{ route('accounts.expenses.create') }}" class="erp-btn-primary erp-btn-sm">+ Record</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-b bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Payment</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($expenses as $expense)
                    <tr>
                        <td class="px-4 py-3">{{ $expense->title }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($expense->amount) }}</td>
                        <td class="px-4 py-3">{{ $expense->expense_date?->format('d-m-Y') }}</td>
                        <td class="px-4 py-3"><x-status-pill :status="$expense->status" /></td>
                        <td class="px-4 py-3">
                            @if ($expense->status === 'approved')
                                <form method="POST" action="{{ route('accounts.expenses.pay', $expense) }}" class="flex gap-1">
                                    @csrf
                                    <input name="payment_reference" class="erp-input max-w-[9rem] text-xs" placeholder="Payment ref." required>
                                    <button class="erp-btn-primary erp-btn-sm">Pay</button>
                                </form>
                            @else
                                <span class="text-xs">{{ $expense->payment_reference ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $expenses->links() }}</div>
@endsection