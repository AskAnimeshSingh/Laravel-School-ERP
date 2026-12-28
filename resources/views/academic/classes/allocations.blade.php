@extends('layouts.app')

@section('title', 'Teacher allocation')

@section('content')
    <x-page-hero title="Teacher allocation" subtitle="Who teaches each section. Teachers see only the sections listed against them.">
        <x-slot:actions>
            <a href="{{ route('classes.index') }}" class="erp-btn-secondary erp-btn-sm">Classes</a>
        </x-slot:actions>
    </x-page-hero>

    @if ($teachers->isEmpty())
        <p class="erp-card mb-4 p-4 text-sm">There are no teacher accounts yet. Create one under Users &amp; Permissions, or from a staff profile.</p>
    @endif

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($sections as $section)
            <section class="erp-card p-4">
                <h2 class="font-semibold">{{ $section->label() }}</h2>
                <ul class="mt-2 space-y-1 text-sm">
                    @forelse ($allocations->get($section->id, collect()) as $allocation)
                        <li class="flex items-center justify-between gap-2">
                            <span>{{ $allocation->user?->name }} @if ($allocation->is_class_teacher)<span class="text-xs font-semibold text-emerald-700">· class teacher</span>@endif</span>
                            @can('classes.manage')
                                <form method="POST" action="{{ route('classes.allocations.destroy', $allocation) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-rose-600 underline">Remove</button>
                                </form>
                            @endcan
                        </li>
                    @empty
                        <li class="text-slate-500">No teacher yet.</li>
                    @endforelse
                </ul>
                @can('classes.manage')
                    <form method="POST" action="{{ route('classes.allocations.store') }}" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                        @csrf
                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                        <select name="user_id" class="erp-input" required aria-label="Teacher for {{ $section->label() }}">
                            <option value="">Choose teacher…</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_class_teacher" value="1"> Class teacher</label>
                        <button class="erp-btn-primary erp-btn-sm w-full">Allocate</button>
                    </form>
                @endcan
            </section>
        @empty
            <p class="text-sm text-slate-500">No sections in this session yet.</p>
        @endforelse
    </div>
@endsection
