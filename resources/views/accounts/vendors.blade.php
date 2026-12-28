@extends('layouts.app')

@section('title', 'Vendors')

@section('content')
    <x-page-hero title="Vendors" subtitle="Suppliers used on purchase requests">
        <x-slot:actions><a href="{{ route('accounts.purchases.index') }}" class="erp-btn-secondary erp-btn-sm">Purchases</a></x-slot:actions>
    </x-page-hero>

    <form method="POST" action="{{ route('accounts.vendors.store') }}" class="erp-card mb-4 grid gap-2 p-4 sm:grid-cols-3">
        @csrf
        <input name="name" class="erp-input" placeholder="Name" required aria-label="Name">
        <input name="phone" class="erp-input" placeholder="Phone" aria-label="Phone">
        <input name="email" type="email" class="erp-input" placeholder="E-mail" aria-label="E-mail">
        <input name="gstin" class="erp-input" placeholder="GSTIN" aria-label="GSTIN">
        <input name="address" class="erp-input" placeholder="Address" aria-label="Address">
        <button class="erp-btn-primary">Add vendor</button>
    </form>

    <div class="space-y-2">
        @forelse ($vendors as $vendor)
            <details class="erp-card p-4">
                <summary class="cursor-pointer font-semibold">{{ $vendor->name }} <span class="text-sm font-normal text-slate-500">{{ $vendor->phone }} @unless($vendor->is_active) · inactive @endunless</span></summary>
                <form method="POST" action="{{ route('accounts.vendors.update', $vendor) }}" class="mt-3 grid gap-2 sm:grid-cols-3">
                    @csrf @method('PUT')
                    @foreach (['name' => 'Name', 'phone' => 'Phone', 'email' => 'E-mail', 'gstin' => 'GSTIN', 'address' => 'Address'] as $field => $label)
                        <input name="{{ $field }}" class="erp-input" value="{{ $vendor->$field }}" placeholder="{{ $label }}" aria-label="{{ $label }}" @required($field === 'name')>
                    @endforeach
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($vendor->is_active)> Active</label>
                    <button class="erp-btn-secondary erp-btn-sm">Save</button>
                </form>
            </details>
        @empty
            <p class="text-sm text-slate-500">No vendors yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $vendors->links() }}</div>
@endsection
