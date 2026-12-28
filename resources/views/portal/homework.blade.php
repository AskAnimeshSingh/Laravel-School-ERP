@extends('layouts.app')

@section('title', __('Homework'))

@section('content')
    @include('portal._header', ['title' => 'Homework'])

    @if ($child)
        <div class="space-y-2">
            @forelse ($homeworks as $item)
                <article class="erp-card p-4 text-sm">
                    <h2 class="font-semibold">{{ $item->title }}</h2>
                    <p class="text-slate-500">{{ $item->subject?->name }} · {{ __('due') }} {{ $item->due_on?->format('d-m-Y') }}</p>
                    @if ($item->description)<p class="mt-2 whitespace-pre-line">{{ $item->description }}</p>@endif
                    @foreach ($item->attachments as $file)
                        <a class="mr-3 mt-2 inline-block underline" href="{{ asset($file->path) }}" target="_blank" rel="noopener">{{ $file->original_name }}</a>
                    @endforeach
                </article>
            @empty
                <p class="erp-card p-5 text-sm text-slate-500">{{ __('Nothing to show yet.') }}</p>
            @endforelse
        </div>
    @endif
@endsection
