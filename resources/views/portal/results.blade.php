@extends('layouts.app')

@section('title', __('Report cards'))

@section('content')
    @include('portal._header', ['title' => 'Report cards'])

    @if ($child)
        <div class="space-y-2">
            @forelse ($cards as $card)
                <div class="erp-card flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                    <span><strong>{{ $card->examination?->name }}</strong> · {{ $card->published_at?->format('d-m-Y') }}</span>
                    <a class="erp-btn-primary erp-btn-sm" href="{{ asset($card->pdf_path) }}" target="_blank" rel="noopener">{{ __('Open') }}</a>
                </div>
            @empty
                <p class="erp-card p-5 text-sm text-slate-500">{{ __('Nothing to show yet.') }}</p>
            @endforelse
        </div>
    @endif
@endsection
