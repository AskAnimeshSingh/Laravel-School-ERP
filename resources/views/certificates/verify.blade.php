<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate verification</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-50 p-6">
    <div class="mx-auto max-w-lg rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-xl font-bold text-slate-900">Certificate verification</h1>
        <p class="mt-1 text-sm text-slate-500">प्रमाण पत्र सत्यापन</p>

        @if (! $certificate)
            <p class="mt-6 text-rose-700">Invalid verification link.</p>
        @elseif ($valid)
            <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                <p class="font-semibold">Valid certificate</p>
                <p class="mt-2 text-sm">{{ $certificate->student->fullName() }}</p>
                <p class="text-sm">{{ $typeLabel }} · {{ $certificate->certificate_no }}</p>
            </div>
        @else
            <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <p class="font-semibold">Cancelled</p>
                <p class="mt-2 text-sm">{{ $certificate->student->fullName() }} · {{ $typeLabel }}</p>
            </div>
        @endif
    </div>
</body>
</html>