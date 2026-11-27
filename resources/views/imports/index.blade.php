@extends('layouts.app')

@section('title', 'Import Center')

@section('content')
    <x-page-hero title="Import Center" subtitle="Dry-run validate → commit CSV imports">
        <x-slot:actions>
            <a href="{{ route('imports.create') }}" class="erp-btn-accent erp-btn-sm">+ New import</a>
            <a href="{{ route('reports.index') }}" class="erp-btn-secondary erp-btn-sm">Reports hub</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Batch', 'Module', 'Status', 'Rows', 'Uploaded', '']">
        @forelse ($batches as $batch)
            <tr>
                <td class="font-mono text-xs">#{{ $batch->id }}</td>
                <td>{{ str_replace('_', ' ', $batch->module) }}</td>
                <td><span class="font-semibold">{{ $batch->status }}</span></td>
                <td class="text-xs">
                    {{ $batch->valid_rows }} valid / {{ $batch->invalid_rows }} invalid
                    @if ($batch->committed_rows)
                        · {{ $batch->committed_rows }} committed
                    @endif
                </td>
                <td class="text-xs text-slate-500">{{ $batch->created_at?->format('d M Y H:i') }} · {{ $batch->uploader?->name }}</td>
                <td><a href="{{ route('imports.show', $batch) }}" class="erp-btn-ghost erp-btn-sm">Open</a></td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="p-8 text-center text-slate-500">No imports yet.</td>
            </tr>
        @endforelse
    </x-data-table>

    <div class="mt-4">{{ $batches->links() }}</div>
@endsection