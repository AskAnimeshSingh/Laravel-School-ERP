@extends('layouts.app')

@section('title', 'Notices')

@section('content')
    <x-page-hero title="Notice board" subtitle="School-wide announcements">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('communication.notices.create') }}" class="erp-btn-primary erp-btn-sm">+ New notice</a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <div class="space-y-3">
        @forelse ($notices as $notice)
            <article class="erp-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $notice->title }}</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ strtoupper($notice->status) }}
                            @if ($notice->published_at)
                                · Published {{ $notice->published_at->format('d-m-Y H:i') }}
                            @endif
                        </p>
                    </div>
                    @if ($canManage && $notice->status === 'draft')
                        <div class="flex gap-2">
                            <a href="{{ route('communication.notices.edit', $notice) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                            <form method="POST" action="{{ route('communication.notices.publish', $notice) }}">
                                @csrf
                                <button class="erp-btn-accent erp-btn-sm">Publish</button>
                            </form>
                        </div>
                    @endif
                </div>
                <div class="mt-3 prose prose-sm max-w-none text-slate-700">{!! nl2br(e($notice->body)) !!}</div>
            </article>
        @empty
            <div class="erp-card p-8 text-center text-slate-500">No notices yet.</div>
        @endforelse
    </div>
@endsection