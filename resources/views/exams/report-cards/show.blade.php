@extends('layouts.app')

@section('title', 'Report card')

@section('content')
    <x-page-hero title="Report card" :subtitle="$reportCard->student?->admission_no">
        <x-slot:actions>
            <a href="{{ route('exams.report-cards.download', $reportCard) }}" class="erp-btn-primary erp-btn-sm">Download HTML</a>
            <a href="{{ route('exams.report-cards.index', $reportCard->examination) }}" class="erp-btn-secondary erp-btn-sm">All cards</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card p-6">
        <p class="text-slate-600">{{ $reportCard->examination?->name }} — published {{ optional($reportCard->published_at)->format('d M Y') }}</p>
        @if ($reportCard->pdf_path)
            <iframe src="{{ asset($reportCard->pdf_path) }}" class="mt-4 h-[480px] w-full rounded border border-slate-200 bg-white"></iframe>
        @endif
    </div>
@endsection