<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Receipt {{ $payment->receipt->receipt_no }}</title>
    @vite(['resources/css/app.css'])
    <style>@media print { .no-print { display: none !important; } body { background: #fff; } }</style>
</head>
<body class="bg-slate-100 p-3 sm:p-8">
    <div class="no-print mx-auto mb-3 flex max-w-2xl flex-wrap gap-2">
        <button type="button" class="erp-btn-primary erp-btn-sm" onclick="window.print()">Print / save as PDF</button>
        <a class="erp-btn-secondary erp-btn-sm" href="{{ url()->previous(route('dashboard')) }}">Back</a>
        @if (session('success'))<span class="self-center text-sm text-emerald-700">{{ session('success') }}</span>@endif
    </div>

    <main class="mx-auto max-w-2xl rounded-xl bg-white p-5 text-sm shadow sm:p-8">
        <header class="border-b border-slate-200 pb-4 text-center">
            <h1 class="text-xl font-bold text-slate-900">{{ $schoolName }}</h1>
            <p class="text-slate-500">Fee receipt · फ़ीस रसीद · {{ $payment->academicSession?->name }}</p>
            @if ($payment->status === 'reversed')
                <p class="mt-2 font-bold uppercase text-rose-600">Reversed — not valid</p>
            @endif
        </header>

        <dl class="grid grid-cols-2 gap-3 py-4">
            <div><dt class="text-slate-500">Receipt no.</dt><dd class="font-mono font-semibold break-all">{{ $payment->receipt->receipt_no }}</dd></div>
            <div><dt class="text-slate-500">Date</dt><dd>{{ $payment->paid_on->format('d-m-Y') }}</dd></div>
            <div><dt class="text-slate-500">Student</dt><dd>{{ $payment->student->fullName() }}</dd></div>
            <div><dt class="text-slate-500">Admission no.</dt><dd class="break-all">{{ $payment->student->admission_no }}</dd></div>
            <div><dt class="text-slate-500">Class</dt><dd>{{ $payment->student->schoolClass?->name }} {{ $payment->student->section?->name }}</dd></div>
            <div><dt class="text-slate-500">Mode</dt><dd class="uppercase">{{ $payment->mode }} {{ $payment->reference_no ?? $payment->cheque_no }}</dd></div>
        </dl>

        <table class="w-full border-t border-slate-200">
            <thead><tr class="text-left text-slate-500"><th class="py-2 font-medium">Paid towards</th><th class="py-2 text-right font-medium">Amount</th></tr></thead>
            <tbody>
                @foreach ($payment->allocations as $allocation)
                    <tr class="border-t border-slate-100">
                        <td class="py-2">{{ $allocation->feeInvoice?->feeInstalment?->name ?? $allocation->feeInvoice?->invoice_no }}</td>
                        <td class="py-2 text-right">{{ \App\Support\Money::format($allocation->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-300 font-bold"><td class="py-2">Total received</td><td class="py-2 text-right">{{ \App\Support\Money::format($payment->amount) }}</td></tr>
            </tfoot>
        </table>

        <p class="mt-8 text-slate-500">Received by {{ $payment->recorder?->name }}</p>
    </main>
</body>
</html>
