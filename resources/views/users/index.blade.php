@extends('layouts.app')

@section('title', 'Users & Permissions')

@section('content')
    <x-page-hero title="Users & permissions" subtitle="Accounts, roles, passwords and access">
        <x-slot:actions>
            @can('permissions.manage')
                <a href="{{ route('users.roles') }}" class="erp-btn-secondary erp-btn-sm">Role permissions</a>
            @endcan
            <a href="{{ route('users.create') }}" class="erp-btn-accent erp-btn-sm">+ New account</a>
        </x-slot:actions>
    </x-page-hero>

    <form method="GET" class="erp-card mb-3 flex flex-wrap gap-2 p-3">
        <input name="q" value="{{ request('q') }}" class="erp-input max-w-xs" placeholder="Name, e-mail or phone" aria-label="Search accounts">
        <select name="role_id" class="erp-input max-w-xs" aria-label="Role">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" @selected(request('role_id') == $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
        <button class="erp-btn-primary erp-btn-sm">Filter</button>
    </form>

    <x-data-table :headers="['Name', 'E-mail', 'Role', 'Last sign-in', 'State', '']">
        @forelse ($users as $user)
            <tr>
                <td class="font-semibold">{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->role?->name }}</td>
                <td>{{ $user->last_login_at?->timezone('Asia/Kolkata')->format('d-m-Y H:i') ?? 'Never' }}</td>
                <td><x-status-pill :status="$user->locked_at ? 'locked' : ($user->is_active ? 'active' : 'inactive')" /></td>
                <td class="text-right">
                    @if (auth()->user()->isManagement() || ! $user->isManagement())
                        <a href="{{ route('users.edit', $user) }}" class="erp-btn-secondary erp-btn-sm">Manage</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No accounts match.</td></tr>
        @endforelse
        <x-slot:footer>{{ $users->links() }}</x-slot:footer>
    </x-data-table>
@endsection
