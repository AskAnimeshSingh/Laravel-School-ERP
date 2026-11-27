@extends('layouts.app')

@section('title', 'Import batch')

@section('content')
    <x-page-hero :title="'Import #'.$batch->id" :subtitle="$batch->source_name ?? 'CSV batch'">
        <x-slot:actions>
            @if ($batch->status === 'dry_run' && auth()->user()->hasPermission('imports.commit'))
                <form method="POST" action="{{ route('imports.commit', $batch) }}" class="inline">
                    @csrf
                    <button class="erp-btn-accent erp-btn-sm" type="submit">Commit {{ $batch->valid_rows }} valid rows</button>
                </form>
            @endif
            <form method="POST" action="{{ route('imports.dry-run', $batch) }}" class="inline">
                @csrf
                <button class="erp-btn-secondary erp-btn-sm" type="submit">Re-run dry-run</button>
            </form>
            <a href="{{ route('imports.template', $batch->module) }}" class="erp-btn-ghost erp-btn-sm">Template</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="erp-card mb-4 grid gap-3 p-5 text-sm sm:grid-cols-4">
        <div><span class="text-slate-500">Module</span><div class="font-semibold">{{ $batch->module }}</div></div>
        <div><span class="text-slate-500">Status</span><div class="font-semibold">{{ $batch->status }}</div></div>
        <div><span class="text-slate-500">Valid / invalid</span><div class="font-semibold">{{ $batch->valid_rows }} / {{ $batch->invalid_rows }}</div></div>
        <div><span class="text-slate-500">Total rows</span><div class="font-semibold">{{ $batch->total_rows }}</div></div>
    </div>

    <x-data-table :headers="['Row', 'Status', 'Payload', 'Error']">
        @foreach ($batch->rows as $row)
            <tr @class(['bg-rose-50/50' => $row->status === 'invalid'])>
                <td class="font-mono text-xs">{{ $row->row_number }}</td>
                <td class="font-semibold">{{ $row->status }}</td>
                <td class="max-w-md truncate text-xs font-mono">{{ json_encode($row->payload) }}</td>
                <td class="text-xs text-rose-700">{{ $row->error_message }}</td>
            </tr>
        @endforeach
    </x-data-table>
@endsection