@extends('layouts.app')

@section('title', 'Accounts')

@section('content')
    <x-page-hero title="Accounts" subtitle="Refunds · reimbursements · purchases · expenses">
        <x-slot:actions>
            @if ($canRefunds)
                <a href="{{ route('accounts.refunds.create') }}" class="erp-btn-primary erp-btn-sm">Request refund</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @if ($canRefunds)
            <a href="{{ route('accounts.refunds.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-sky-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-sky-700">Refunds</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Fee refunds</div>
                <p class="mt-1 text-sm text-slate-500">Approve → execute · preserve payment history</p>
            </a>
        @endif

        @if ($canReimburse)
            <a href="{{ route('accounts.reimbursements.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-amber-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Reimbursements</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Staff claims</div>
                <p class="mt-1 text-sm text-slate-500">Recommend · management approve · pay</p>
            </a>
        @endif

        @if ($canPurchase)
            <a href="{{ route('accounts.purchases.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-violet-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-violet-700">Purchases</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">Purchase orders</div>
                <p class="mt-1 text-sm text-slate-500">Quotations · principal check · PO issue</p>
            </a>
        @endif

        @if ($canExpense)
            <a href="{{ route('accounts.expenses.index') }}" class="erp-card block p-5 transition hover:ring-2 hover:ring-rose-200">
                <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Expenses</div>
                <div class="mt-2 text-lg font-semibold text-slate-900">School expenses</div>
                <p class="mt-1 text-sm text-slate-500">Record · approve · pay</p>
            </a>
        @endif
    </div>
@endsection