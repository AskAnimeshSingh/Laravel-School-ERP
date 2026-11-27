@extends('layouts.app')

@section('title', $certificate->certificate_no)

@section('content')
    <x-page-hero :title="$typeLabel" :subtitle="$certificate->certificate_no">
        <x-slot:actions>
            @if ($canDownload && $certificate->file_path)
                <a href="{{ route('certificates.download', $certificate) }}" class="erp-btn-primary erp-btn-sm">Download</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card space-y-2 p-6 text-sm">
        <p><strong>Student:</strong> {{ $certificate->student->fullName() }} ({{ $certificate->student->admission_no }})</p>
        <p><strong>Status:</strong> {{ strtoupper($certificate->status) }}</p>
        <p><strong>Issued on:</strong> {{ $certificate->issued_on->format('d-m-Y') }}</p>
        <p><strong>Issued by:</strong> {{ $certificate->issuer?->name }}</p>
        <p class="text-xs text-slate-500">Verify: {{ route('certificates.verify', $certificate->verify_token) }}</p>
        @if ($certificate->file_path)
            <iframe src="{{ asset($certificate->file_path) }}" class="mt-4 h-96 w-full rounded border border-slate-200"></iframe>
        @endif
    </div>

    @if ($canCancel)
        <form method="POST" action="{{ route('certificates.cancel', $certificate) }}" class="erp-card mt-4 max-w-xl space-y-3 p-6">
            @csrf
            <h3 class="font-semibold text-rose-800">Cancel certificate</h3>
            <textarea name="cancel_reason" class="erp-input" rows="3" required placeholder="Reason for cancellation"></textarea>
            <button class="erp-btn-danger erp-btn-sm">Cancel certificate</button>
        </form>
    @endif
@endsection