@extends('layouts.app')

@section('title', __('Fees'))

@section('content')
    @include('portal._header', ['title' => 'Fees'])

    @if ($child)
        <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
            @foreach (['original' => 'Total', 'late_fee' => 'Late fee', 'waived' => 'Waived', 'paid' => 'Paid', 'outstanding' => 'Pending'] as $key => $label)
                <div class="erp-card p-4"><span class="text-xs font-semibold uppercase text-slate-500">{{ __($label) }}</span><span class="mt-1 block text-lg font-bold">{{ $ledger['formatted'][$key] }}</span></div>
            @endforeach
        </div>

        <h2 class="mb-2 text-sm font-semibold">{{ __('Invoices') }}</h2>
        <x-data-table :headers="[__('Due date'), __('Amount'), __('Late fee'), __('Pending'), __('Status')]">
            @forelse ($ledger['invoices'] as $invoice)
                <tr>
                    <td class="whitespace-nowrap">{{ $invoice->due_on?->format('d-m-Y') }}</td>
                    <td>{{ \App\Support\Money::format($invoice->original_amount) }}</td>
                    <td>{{ \App\Support\Money::format($invoice->late_fee_amount) }}</td>
                    <td class="font-semibold">{{ \App\Support\Money::format($invoice->outstanding_amount) }}</td>
                    <td><x-status-pill :status="$invoice->status" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ __('Nothing to show yet.') }}</td></tr>
            @endforelse
        </x-data-table>

        <h2 class="mb-2 mt-5 text-sm font-semibold">{{ __('Receipts') }}</h2>
        <x-data-table :headers="[__('Receipt'), __('Date'), __('Amount'), '']">
            @forelse ($ledger['payments'] as $payment)
                <tr>
                    <td class="font-mono text-xs">{{ $payment->receipt?->receipt_no }}</td>
                    <td>{{ $payment->paid_on?->format('d-m-Y') }}</td>
                    <td>{{ \App\Support\Money::format($payment->amount) }}</td>
                    <td class="text-right">
                        @if ($payment->status === 'posted')
                            <a class="erp-btn-secondary erp-btn-sm" href="{{ route('portal.receipt', $payment) }}">{{ __('Open') }}</a>
                        @else
                            <x-status-pill :status="$payment->status" />
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">{{ __('Nothing to show yet.') }}</td></tr>
            @endforelse
        </x-data-table>

        @if ($ledger['adjustments']->isNotEmpty())
            <h2 class="mb-2 mt-5 text-sm font-semibold">{{ __('Concessions and scholarships') }}</h2>
            <x-data-table :headers="[__('Type'), __('Amount'), __('Status')]">
                @foreach ($ledger['adjustments'] as $adjustment)
                    <tr><td class="capitalize">{{ __($adjustment->type) }}</td><td>{{ \App\Support\Money::format($adjustment->amount) }}</td><td><x-status-pill :status="$adjustment->status" /></td></tr>
                @endforeach
            </x-data-table>
        @endif

        <p class="mt-4 text-sm text-slate-500">{{ __('Please pay at the school office by cash or UPI. Online payment is not yet available.') }}</p>
    @endif
@endsection
