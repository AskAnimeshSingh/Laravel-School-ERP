@extends('layouts.app')

@section('title', 'Role permissions')

@section('content')
    <x-page-hero title="Role permissions" subtitle="Management accounts always have every permission">
        <x-slot:actions><a href="{{ route('users.index') }}" class="erp-btn-secondary erp-btn-sm">All accounts</a></x-slot:actions>
    </x-page-hero>

    <div class="space-y-3">
        @foreach ($roles as $role)
            <details class="erp-card p-4" @if (session('open_role') == $role->id) open @endif>
                <summary class="cursor-pointer font-semibold">{{ $role->name }} <span class="text-xs font-normal text-slate-500">· {{ $role->permissions->count() }} permissions</span></summary>
                <form method="POST" action="{{ route('users.roles.update', $role) }}" class="mt-4">
                    @csrf @method('PUT')
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($groups as $group => $items)
                            <fieldset>
                                <legend class="mb-1 text-xs font-bold uppercase text-slate-500">{{ $group }}</legend>
                                @foreach ($items as $permission)
                                    <label class="mb-1 flex items-start gap-2 text-sm">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id))>
                                        <span>{{ $permission->name }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        @endforeach
                    </div>
                    <button class="erp-btn-primary erp-btn-sm mt-4">Save {{ $role->name }}</button>
                </form>
            </details>
        @endforeach
    </div>
@endsection
