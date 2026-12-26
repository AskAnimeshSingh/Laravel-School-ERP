@extends('layouts.app')
@section('title', 'Website pages')
@section('content')
    @include('website.admin.partials.nav', ['heading' => 'Website pages'])
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-slate-500">Open a page to change its text, pictures and sections. Arrows change the menu order.</p>
        <a href="{{ route('admin.website.pages.create') }}" class="erp-btn-primary">+ New page</a>
    </div>
    <ul class="space-y-2">
        @foreach ($pages as $page)
            @include('website.admin.pages.row', ['page' => $page, 'first' => $loop->first, 'last' => $loop->last, 'isChild' => false])
            @foreach ($children->get($page->id, collect()) as $child)
                @include('website.admin.pages.row', ['page' => $child, 'first' => $loop->first, 'last' => $loop->last, 'isChild' => true])
            @endforeach
        @endforeach
    </ul>
@endsection
