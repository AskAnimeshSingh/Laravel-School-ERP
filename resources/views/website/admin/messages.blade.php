@extends('layouts.app')
@section('title', 'Website messages')
@section('content')
    @include('website.admin.partials.nav', ['heading' => 'Contact form messages'])
    <div class="space-y-3">
        @forelse ($messages as $message)
            <article class="erp-card p-4 {{ $message->read_at ? '' : 'border-l-4 border-l-amber-500' }}">
                <p class="font-semibold">{{ $message->name }} · <a href="tel:{{ $message->phone }}" class="text-sky-700 underline">{{ $message->phone }}</a>@if ($message->email) · <a href="mailto:{{ $message->email }}" class="text-sky-700 underline">{{ $message->email }}</a>@endif</p>
                <p class="text-xs text-slate-500">{{ $message->created_at->timezone('Asia/Kolkata')->format('d-m-Y h:i a') }}{{ $message->subject ? ' · '.$message->subject : '' }}</p>
                <p class="mt-2 whitespace-pre-line break-words text-sm">{{ $message->message }}</p>
                <div class="mt-2 flex flex-wrap">
                    @unless ($message->read_at)
                        <form method="POST" action="{{ route('admin.website.messages.read', $message) }}">@csrf<button class="erp-btn-secondary erp-btn-sm">Mark as read</button></form>
                    @endunless
                    <form method="POST" action="{{ route('admin.website.messages.destroy', $message) }}" onsubmit="return confirm('Delete this message?')">@csrf @method('DELETE')<button class="erp-btn-danger erp-btn-sm">Delete</button></form>
                </div>
            </article>
        @empty
            <p class="text-sm text-slate-500">No messages yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
