<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report->name }}</title>
    @vite(['resources/css/app.css'])
    <style>@media print { .no-print { display: none !important; } @page { size: landscape; margin: 10mm; } }</style>
</head>
<body class="bg-white p-4 text-sm">
    <p class="no-print mb-3"><button type="button" class="erp-btn-primary erp-btn-sm" onclick="window.print()">Print / save as PDF</button></p>
    <h1 class="text-lg font-bold">{{ $schoolName }}</h1>
    <p class="mb-3 text-slate-600">{{ $report->name }} · {{ $session?->name }} · {{ \Illuminate\Support\Carbon::parse($from)->format('d-m-Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d-m-Y') }} · {{ count($rows) }} rows</p>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
            <thead><tr>@foreach ($headers as $header)<th class="border border-slate-300 px-2 py-1 text-left">{{ $header }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>@foreach ($row as $cell)<td class="border border-slate-300 px-2 py-1 align-top">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td class="border border-slate-300 px-2 py-4" colspan="{{ count($headers) }}">No records for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
