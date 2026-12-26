@extends('layouts.app')
@section('title', 'News and events')
@section('content')
    @include('website.admin.partials.nav', ['heading' => 'News, notices, events & achievements'])
    <a href="{{ route('admin.website.posts.create') }}" class="erp-btn-primary">Add post</a>
    <div class="dt-wrap mt-3 overflow-x-auto">
        <table class="dt-table min-w-[36rem]">
            <thead><tr><th>Title</th><th>Type</th><th>Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td class="font-semibold">{{ $post->title }}</td>
                        <td>{{ \App\Models\WebsitePost::TYPES[$post->type] ?? $post->type }}</td>
                        <td>{{ ($post->event_date ?? $post->published_at)?->format('d-m-Y') }}</td>
                        <td>{{ $post->is_published ? 'Published' : 'Draft' }}</td>
                        <td><a href="{{ route('admin.website.posts.edit', $post) }}" class="erp-btn-secondary erp-btn-sm">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No posts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
