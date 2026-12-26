@extends('layouts.app')
@section('title', 'Website gallery')
@section('content')
    @include('website.admin.partials.nav', ['heading' => 'Gallery'])
    <a href="{{ route('admin.website.gallery.create') }}" class="erp-btn-primary">Add photo or video</a>
    <div class="mt-3 grid grid-cols-2 gap-4 md:grid-cols-4">
        @forelse ($items as $item)
            <div class="erp-card overflow-hidden">
                @if ($item->image_path)
                    <img src="{{ asset($item->image_path) }}" alt="" class="aspect-square w-full object-cover">
                @else
                    <div class="flex aspect-square items-center justify-center bg-slate-100 text-sm">Video</div>
                @endif
                <div class="p-2 text-sm">
                    <p class="truncate font-semibold">{{ $item->title ?: $item->album }}</p>
                    <p class="text-xs text-slate-500">{{ $item->album }}{{ $item->is_active ? '' : ' · hidden' }}</p>
                    <a href="{{ route('admin.website.gallery.edit', $item) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.website.gallery.destroy', $item) }}" class="inline" onsubmit="return confirm('Remove from gallery?')">
                        @csrf @method('DELETE')
                        <button class="erp-btn-danger erp-btn-sm">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="col-span-full text-sm text-slate-500">No photos yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
