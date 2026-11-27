@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <x-page-hero title="Notification inbox" subtitle="In-app alerts">
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="erp-btn-secondary erp-btn-sm">Mark all read</button>
            </form>
        </x-slot:actions>
    </x-page-hero>

    <div class="space-y-2">
        @forelse ($notifications as $notification)
            @php $data = $notification->data; @endphp
            <article @class(['erp-card p-4 text-sm', 'ring-2 ring-sky-100' => is_null($notification->read_at)])>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $data['title'] ?? 'Notification' }}</div>
                        <p class="mt-1 text-slate-600">{{ $data['message'] ?? '' }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>
                    @if (is_null($notification->read_at))
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            <button class="erp-btn-ghost erp-btn-sm">Mark read</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="erp-card p-8 text-center text-slate-500">No notifications.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection