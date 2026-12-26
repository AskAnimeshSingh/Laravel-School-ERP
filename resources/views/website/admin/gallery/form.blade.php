@extends('layouts.app')
@section('title', 'Gallery item')
@section('content')
    @include('website.admin.partials.nav', ['heading' => $item->exists ? 'Edit gallery item' : 'Add to gallery'])
    <form method="POST" action="{{ $item->exists ? route('admin.website.gallery.update', $item) : route('admin.website.gallery.store') }}" enctype="multipart/form-data" class="erp-card space-y-4 p-5">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="grid gap-4 md:grid-cols-2">
            @include('website.admin.partials.field', ['name' => 'album', 'label' => 'Album (e.g. Annual Day)', 'value' => $item->album, 'type' => 'text', 'required' => true, 'class' => ''])
            @include('website.admin.partials.field', ['name' => 'title', 'label' => 'Caption', 'value' => $item->title, 'type' => 'text', 'required' => false, 'class' => ''])
            @include('website.admin.partials.field', ['name' => 'video_url', 'label' => 'YouTube / Vimeo link (for videos)', 'value' => $item->video_url, 'type' => 'url', 'required' => false, 'class' => ''])
            @include('website.admin.partials.field', ['name' => 'sort_order', 'label' => 'Order', 'value' => $item->sort_order, 'type' => 'number', 'required' => false, 'class' => ''])
        </div>
        @include('website.admin.partials.image', ['name' => 'image_path', 'label' => 'Photo', 'path' => $item->image_path])
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))> Visible on website</label>
        <button class="erp-btn-primary">Save</button>
    </form>
@endsection
