@extends('layouts.app')

@section('title', 'Fee Heads')

@section('content')
    <x-page-hero title="Fee Heads" subtitle="Master codes used in plans and invoices">
        <x-slot:actions>
            <a href="{{ route('fees.index') }}" class="erp-btn-secondary erp-btn-sm">Fee hub</a>
            @if (auth()->user()->hasPermission('imports.run'))
                <a href="{{ route('imports.create', ['module' => 'fee_heads']) }}" class="erp-btn-secondary erp-btn-sm">Import</a>
            @endif
        </x-slot:actions>
    </x-page-hero>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="erp-card p-5 lg:col-span-2">
            <x-data-table :headers="['Code', 'Name (EN)', 'Type', 'Active', 'Order', '']">
                @foreach ($heads as $head)
                    <tr>
                        <td class="font-mono text-xs font-semibold">{{ $head->code }}</td>
                        <td>{{ $head->name_en }}</td>
                        <td class="text-xs">
                            @if ($head->is_optional)
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-amber-800">Optional</span>
                            @else
                                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-emerald-800">Fixed</span>
                            @endif
                            @if ($head->is_one_time)
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">One-time</span>
                            @endif
                        </td>
                        <td>@if($head->is_active)<span class="text-emerald-600">Yes</span>@else<span class="text-slate-400">No</span>@endif</td>
                        <td>{{ $head->sort_order }}</td>
                        <td class="text-right">
                            <a href="{{ route('fees.heads.edit', $head) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        </div>

        <div class="erp-card p-5">
            <h2 class="text-lg font-semibold text-slate-900">Add head</h2>
            <form method="POST" action="{{ route('fees.heads.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Code</label>
                    <input name="code" class="erp-input" required maxlength="30" placeholder="TRANSPORT">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Name (English)</label>
                    <input name="name_en" class="erp-input" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Name (Hindi)</label>
                    <input name="name_hi" class="erp-input">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Sort order</label>
                    <input name="sort_order" type="number" class="erp-input" value="100">
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_one_time" value="1"> One-time (admission/caution)</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_optional" value="1"> Optional / non-fixed</label>
                <button class="erp-btn-primary w-full">Save head</button>
            </form>
        </div>
    </div>
@endsection