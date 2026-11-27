@extends('layouts.app')

@section('title', 'Payroll '.$run->periodLabel())

@section('content')
    <x-page-hero :title="'Payroll '.$run->periodLabel()" :subtitle="$run->status" />

    <div class="erp-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="p-3">Employee</th><th class="p-3">Net</th><th class="p-3">Payslip</th></tr>
            </thead>
            <tbody>
                @foreach ($run->payslips as $payslip)
                    <tr class="border-t">
                        <td class="p-3">{{ $payslip->staff?->fullName() }} ({{ $payslip->staff?->employee_code }})</td>
                        <td class="p-3">₹{{ $payslip->net }}</td>
                        <td class="p-3">
                            @if ($payslip->pdf_path)
                                <a href="{{ route('staff.payroll.payslip.download', $payslip) }}" class="text-emerald-700">Download</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection