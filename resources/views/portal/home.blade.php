@extends('layouts.app')

@section('title', __('Parent portal'))

@section('content')
    @include('portal._header', ['title' => 'Parent portal'])

    @if ($child)
        <div class="grid gap-3 sm:grid-cols-3">
            <a href="{{ route('portal.attendance') }}" class="erp-card p-4">
                <span class="text-xs font-semibold uppercase text-slate-500">{{ __('Attendance this month') }}</span>
                <span class="mt-1 block text-2xl font-bold">{{ $marked ? round($present / $marked * 100).'%' : '—' }}</span>
                <span class="text-sm text-slate-500">{{ $present }} / {{ $marked }} {{ __('days') }}</span>
            </a>
            <a href="{{ route('portal.fees') }}" class="erp-card p-4">
                <span class="text-xs font-semibold uppercase text-slate-500">{{ __('Fees pending') }}</span>
                <span class="mt-1 block text-2xl font-bold">{{ $outstanding }}</span>
                <span class="text-sm text-slate-500">{{ __('Invoices and receipts') }}</span>
            </a>
            <a href="{{ route('portal.results') }}" class="erp-card p-4">
                <span class="text-xs font-semibold uppercase text-slate-500">{{ __('Report cards') }}</span>
                <span class="mt-1 block text-2xl font-bold">{{ __('View') }}</span>
            </a>
        </div>

        <section class="erp-card mt-4 p-4">
            <h2 class="mb-2 font-semibold">{{ __('Latest homework') }}</h2>
            @forelse ($homework as $item)
                <p class="border-t border-slate-100 py-2 text-sm"><strong>{{ $item->title }}</strong> · {{ $item->subject?->name }} · {{ __('due') }} {{ $item->due_on?->format('d-m-Y') }}</p>
            @empty
                <p class="text-sm text-slate-500">{{ __('Nothing to show yet.') }}</p>
            @endforelse
        </section>
    @endif
@endsection
