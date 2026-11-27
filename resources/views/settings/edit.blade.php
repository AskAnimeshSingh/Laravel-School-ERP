@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">System Settings</h1>
    <p class="mb-6 text-sm text-slate-500">Dynamic school data — identity, SMTP, sidebar labels. Logos store in <code>public/uploads</code>.</p>

    <div class="grid gap-6 xl:grid-cols-2">
        @can('settings.identity')
            <section class="erp-card p-5">
                <h2 class="text-lg font-semibold">School identity</h2>
                <form method="POST" action="{{ route('settings.identity') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm">Name (English)</label>
                        <input name="name_en" class="erp-input" value="{{ old('name_en', $identity['name_en'] ?? '') }}" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Name (Hindi)</label>
                        <input name="name_hi" class="erp-input" value="{{ old('name_hi', $identity['name_hi'] ?? '') }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Short name</label>
                        <input name="short_name" class="erp-input" value="{{ old('short_name', $identity['short_name'] ?? '') }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Address</label>
                        <textarea name="address" class="erp-input" rows="2">{{ old('address', $identity['address'] ?? '') }}</textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm">Phone</label>
                            <input name="phone" class="erp-input" value="{{ old('phone', $identity['phone'] ?? '') }}">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm">Email</label>
                            <input name="email" type="email" class="erp-input" value="{{ old('email', $identity['email'] ?? '') }}">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Logo (public/uploads/school/logo)</label>
                        <input type="file" name="logo" accept="image/*" class="erp-input">
                        @if (! empty($identity['logo_path']))
                            <img src="{{ asset($identity['logo_path']) }}" alt="Logo" class="mt-2 h-16 rounded-lg border object-cover">
                        @endif
                    </div>
                    <button class="erp-btn-primary">Save identity</button>
                </form>
            </section>
        @endcan

        @can('settings.smtp')
            <section class="erp-card p-5">
                <h2 class="text-lg font-semibold">SMTP</h2>
                <form method="POST" action="{{ route('settings.smtp') }}" class="mt-4 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm">Host</label>
                            <input name="host" class="erp-input" value="{{ old('host', $smtp['host'] ?? '') }}">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm">Port</label>
                            <input name="port" type="number" class="erp-input" value="{{ old('port', $smtp['port'] ?? 587) }}">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm">Encryption</label>
                            <input name="encryption" class="erp-input" value="{{ old('encryption', $smtp['encryption'] ?? 'tls') }}">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm">Username</label>
                            <input name="username" class="erp-input" value="{{ old('username', $smtp['username'] ?? '') }}">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Password</label>
                        <input name="password" type="password" class="erp-input" placeholder="Leave blank to keep current">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm">From name</label>
                            <input name="from_name" class="erp-input" value="{{ old('from_name', $smtp['from_name'] ?? '') }}">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm">From address</label>
                            <input name="from_address" type="email" class="erp-input" value="{{ old('from_address', $smtp['from_address'] ?? '') }}">
                        </div>
                    </div>
                    <button class="erp-btn-primary">Save SMTP</button>
                </form>
            </section>
        @endcan
    </div>

    @can('settings.sidebar')
        <section class="erp-card mt-6 p-5">
            <h2 class="text-lg font-semibold">Sidebar rename</h2>
            <p class="mb-4 text-sm text-slate-500">Change English/Hindi labels and order without code deploy.</p>
            <form method="POST" action="{{ route('settings.sidebar') }}" class="space-y-3">
                @csrf
                @foreach ($sidebarItems as $index => $item)
                    <div class="grid gap-2 rounded-lg border border-slate-100 p-3 md:grid-cols-5">
                        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                        <div class="text-sm font-medium text-slate-700 md:col-span-1">{{ $item->key }}</div>
                        <input name="items[{{ $index }}][label_en]" class="erp-input" value="{{ $item->label_en }}" required>
                        <input name="items[{{ $index }}][label_hi]" class="erp-input" value="{{ $item->label_hi }}">
                        <input name="items[{{ $index }}][sort_order]" type="number" class="erp-input" value="{{ $item->sort_order }}">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="items[{{ $index }}][is_active]" value="1" @checked($item->is_active)> Active
                        </label>
                    </div>
                @endforeach
                <button class="erp-btn-primary">Save sidebar</button>
            </form>
        </section>
    @endcan
@endsection
