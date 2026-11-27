@extends('layouts.app')

@section('title', 'Homework')

@section('content')
    <x-page-hero title="Homework" subtitle="Class-wise assignments">
        <x-slot:actions>
            @if (auth()->user()->hasPermission('homework.manage'))
                <a href="{{ route('homework.create') }}" class="erp-btn-accent erp-btn-sm">+ New</a>
            @endif
            <a href="{{ route('exams.index') }}" class="erp-btn-secondary erp-btn-sm">Exams hub</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Title', 'Class', 'Due', 'Status', '']">
        @forelse ($homeworks as $item)
            <tr>
                <td class="font-medium">{{ $item->title }}</td>
                <td>{{ $item->schoolClass?->name }} @if($item->section) / {{ $item->section->name }} @endif</td>
                <td>{{ $item->due_on->format('d M Y') }}</td>
                <td><x-status-pill :status="$item->status" /></td>
                <td class="text-right">
                    @if (auth()->user()->hasPermission('homework.manage') && $item->status === 'draft')
                        <a href="{{ route('homework.edit', $item) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                        <form method="POST" action="{{ route('homework.publish', $item) }}" class="inline">
                            @csrf
                            <button class="erp-btn-primary erp-btn-sm">Publish</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-8 text-center text-slate-500">No homework found.</td></tr>
        @endforelse
    </x-data-table>
@endsection