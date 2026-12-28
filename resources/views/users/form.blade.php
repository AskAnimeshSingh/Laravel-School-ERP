@extends('layouts.app')

@section('title', $account->exists ? $account->name : 'New account')

@section('content')
    <x-page-hero :title="$account->exists ? $account->name : 'New account'" :subtitle="$account->exists ? $account->email : 'A temporary password is shown once after you save'">
        <x-slot:actions><a href="{{ route('users.index') }}" class="erp-btn-secondary erp-btn-sm">All accounts</a></x-slot:actions>
    </x-page-hero>

    @if (session('temporary_password'))
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="alert">
            Temporary password: <code class="select-all text-base font-bold">{{ session('temporary_password') }}</code><br>
            Give it to the person now. It will not be shown again, and they must change it when they sign in.
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}" class="erp-card space-y-3 p-5">
            @csrf
            @if ($account->exists) @method('PUT') @endif
            <label class="block text-sm">Name<input name="name" class="erp-input mt-1 w-full" value="{{ old('name', $account->name) }}" required></label>
            <label class="block text-sm">E-mail (used to sign in)<input type="email" name="email" class="erp-input mt-1 w-full" value="{{ old('email', $account->email) }}" required></label>
            <label class="block text-sm">Phone<input name="phone" class="erp-input mt-1 w-full" value="{{ old('phone', $account->phone) }}"></label>
            <label class="block text-sm">Role
                <select name="role_id" class="erp-input mt-1 w-full" required>
                    <option value="">Choose…</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(old('role_id', $account->role_id) == $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="erp-btn-primary">{{ $account->exists ? 'Save changes' : 'Create account' }}</button>
        </form>

        @if ($account->exists)
            <div class="space-y-4">
                <div class="erp-card p-5">
                    <h2 class="mb-3 font-semibold">Access</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach (array_filter([
                            'reset' => 'Reset password',
                            $account->is_active ? 'deactivate' : 'activate' => $account->is_active ? 'Deactivate' : 'Activate',
                            $account->locked_at ? 'unlock' : 'lock' => $account->locked_at ? 'Unlock' : 'Lock',
                            'signout' => 'Sign out everywhere',
                        ]) as $action => $label)
                            <form method="POST" action="{{ route('users.action', [$account, $action]) }}">
                                @csrf
                                <button class="erp-btn-secondary erp-btn-sm">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
                <div class="erp-card p-5">
                    <h2 class="mb-2 font-semibold">Sign-in history</h2>
                    <ul class="space-y-1 text-sm text-slate-600">
                        @forelse ($history as $entry)
                            <li>{{ str_replace(['_', '.'], ' ', $entry->action) }} · {{ $entry->created_at->timezone('Asia/Kolkata')->format('d-m-Y H:i') }} · {{ $entry->ip_address }}</li>
                        @empty
                            <li>Nothing recorded yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endif
    </div>

    @if ($account->exists && $permissions->isNotEmpty() && ! $account->isManagement() && ! $account->hasRole('parent', 'student'))
        <form method="POST" action="{{ route('users.permissions', $account) }}" class="erp-card mt-4 p-5">
            @csrf
            <h2 class="font-semibold">Personal permissions</h2>
            <p class="mb-3 text-sm text-slate-500">Leave on “Role” unless this person needs something different from others with the same role.</p>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($permissions as $group => $items)
                    <fieldset>
                        <legend class="mb-1 text-xs font-bold uppercase text-slate-500">{{ $group }}</legend>
                        @foreach ($items as $permission)
                            @php $override = $account->permissionOverrides->firstWhere('id', $permission->id); @endphp
                            <label class="mb-1 flex items-center justify-between gap-2 text-sm">
                                <span>{{ $permission->name }}</span>
                                <select name="override[{{ $permission->id }}]" class="rounded border border-slate-200 px-1 py-0.5 text-xs">
                                    <option value="">Role ({{ $account->role?->permissions->contains('id', $permission->id) ? 'yes' : 'no' }})</option>
                                    <option value="allow" @selected($override && $override->pivot->allowed)>Allow</option>
                                    <option value="deny" @selected($override && ! $override->pivot->allowed)>Deny</option>
                                </select>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
            <button class="erp-btn-primary erp-btn-sm mt-4">Save permissions</button>
        </form>
    @endif
@endsection
