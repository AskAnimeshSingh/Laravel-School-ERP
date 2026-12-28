@extends('layouts.app')

@section('title', 'Class & Subject')

@section('content')
    <x-page-hero title="Class & Subject Studio" subtitle="Shape Nursery–8 structure, sections and subjects for the live session">
        <x-slot:actions>
            <a href="{{ route('academic.sessions.index') }}" class="erp-btn-secondary erp-btn-sm">Sessions</a>
            <a href="{{ route('classes.allocations.index') }}" class="erp-btn-secondary erp-btn-sm">Teacher allocation</a>
            <a href="{{ route('students.index') }}" class="erp-btn-accent erp-btn-sm">Students</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-4 xl:grid-cols-3">
        <section class="erp-card p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-lg font-semibold">Classes</h2>
                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-700">{{ $classes->count() }}</span>
            </div>
            <form method="POST" action="{{ route('classes.store') }}" class="space-y-2 rounded-xl bg-slate-50 p-3">
                @csrf
                <input name="code" class="erp-input" placeholder="Code e.g. NUR" required>
                <input name="name" class="erp-input" placeholder="Name e.g. Nursery" required>
                <input name="name_hi" class="erp-input" placeholder="Hindi name">
                <input name="sort_order" type="number" class="erp-input" placeholder="Sort order" value="0">
                <button class="erp-btn-primary w-full">Add class</button>
            </form>
            <div class="mt-4 max-h-80 space-y-2 overflow-y-auto">
                @foreach ($classes as $class)
                    <details class="rounded-xl border border-slate-100 px-3 py-2.5 hover:bg-sky-50">
                        <summary class="flex cursor-pointer items-center justify-between">
                            <div>
                                <div class="font-semibold">{{ $class->name }}</div>
                                <div class="text-xs text-slate-500">{{ $class->code }} · {{ $class->sections_count }} sections</div>
                            </div>
                            <span class="sidebar-icon !bg-emerald-50 !text-emerald-700">{{ $class->sort_order }}</span>
                        </summary>
                        @can('classes.manage')
                            <form method="POST" action="{{ route('classes.update', $class) }}" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                                @csrf
                                @method('PUT')
                                <input name="name" class="erp-input text-sm" value="{{ $class->name }}" required>
                                <input name="name_hi" class="erp-input text-sm" value="{{ $class->name_hi }}" placeholder="Hindi name">
                                <label class="flex items-center gap-2 text-xs">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($class->is_active)> Active
                                </label>
                                <button class="erp-btn-primary erp-btn-sm w-full">Update class</button>
                            </form>
                        @endcan
                    </details>
                @endforeach
            </div>
        </section>

        <section class="erp-card p-5">
            <h2 class="mb-3 text-lg font-semibold">Sections</h2>
            <form method="POST" action="{{ route('sections.store') }}" class="space-y-2 rounded-xl bg-slate-50 p-3">
                @csrf
                <select name="academic_session_id" class="erp-input" required>
                    @foreach ($sessions as $session)
                        <option value="{{ $session->id }}" @selected($session->id == $sessionId)>{{ $session->name }}</option>
                    @endforeach
                </select>
                <select name="school_class_id" class="erp-input" required>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input name="name" class="erp-input" placeholder="Sec A" required>
                    <input name="capacity" type="number" class="erp-input" placeholder="Capacity">
                </div>
                <button class="erp-btn-accent w-full">Add section</button>
            </form>
            <div class="mt-4 max-h-80 space-y-2 overflow-y-auto">
                @forelse ($sections as $section)
                    <details class="rounded-xl border border-slate-100 px-3 py-2.5 hover:bg-amber-50">
                        <summary>
                            <div class="font-semibold">{{ $section->label() }}</div>
                            <div class="text-xs text-slate-500">{{ $section->academicSession?->name }}</div>
                        </summary>
                        @can('classes.manage')
                            <form method="POST" action="{{ route('sections.update', $section) }}" class="mt-2 space-y-2 border-t border-slate-100 pt-2">
                                @csrf
                                @method('PUT')
                                <input name="name" class="erp-input text-sm" value="{{ $section->name }}" required>
                                <input name="name_hi" class="erp-input text-sm" value="{{ $section->name_hi }}" placeholder="Hindi name">
                                <input name="capacity" type="number" class="erp-input text-sm" value="{{ $section->capacity }}" placeholder="Capacity">
                                <label class="flex items-center gap-2 text-xs">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($section->is_active)> Active
                                </label>
                                <button class="erp-btn-accent erp-btn-sm w-full">Update section</button>
                            </form>
                        @endcan
                    </details>
                @empty
                    <p class="text-sm text-slate-500">No sections for this session yet.</p>
                @endforelse
            </div>
        </section>

        <section class="erp-card p-5">
            <h2 class="mb-3 text-lg font-semibold">Subjects</h2>
            <form method="POST" action="{{ route('subjects.store') }}" class="space-y-2 rounded-xl bg-slate-50 p-3">
                @csrf
                <input name="code" class="erp-input" placeholder="Code e.g. HIN" required>
                <input name="name" class="erp-input" placeholder="Subject name" required>
                <input name="name_hi" class="erp-input" placeholder="Hindi name">
                <div class="max-h-36 space-y-1 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2">
                    @foreach ($classes as $class)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="school_class_ids[]" value="{{ $class->id }}"> {{ $class->name }}
                        </label>
                    @endforeach
                </div>
                <button class="erp-btn-success w-full">Add subject</button>
            </form>
            <div class="mt-4 max-h-80 space-y-2 overflow-y-auto">
                @foreach ($subjects as $subject)
                    <details class="rounded-xl border border-slate-100 px-3 py-2">
                        <summary class="cursor-pointer text-sm font-semibold text-sky-800">{{ $subject->name }} <span class="font-mono text-xs text-slate-400">({{ $subject->code }})</span></summary>
                        @can('classes.manage')
                            <form method="POST" action="{{ route('subjects.update', $subject) }}" class="mt-2 space-y-2 border-t border-slate-100 pt-2">
                                @csrf
                                @method('PUT')
                                <input name="name" class="erp-input text-sm" value="{{ $subject->name }}" required>
                                <input name="name_hi" class="erp-input text-sm" value="{{ $subject->name_hi }}" placeholder="Hindi name">
                                <label class="flex items-center gap-2 text-xs">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($subject->is_active)> Active
                                </label>
                                <button class="erp-btn-success erp-btn-sm w-full">Update subject</button>
                            </form>
                        @endcan
                    </details>
                @endforeach
            </div>
        </section>
    </div>
@endsection
