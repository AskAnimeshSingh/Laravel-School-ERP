@extends('layouts.app')

@section('title', 'Holiday calendar')

@section('content')
    <x-page-hero title="Holiday calendar" subtitle="Academic session holidays">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('holidays.create') }}" class="erp-btn-primary erp-btn-sm">+ Add holiday</a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <form method="GET" class="erp-card mb-4 flex flex-wrap gap-3 p-4">
        <input type="number" name="month" class="erp-input w-24" min="1" max="12" value="{{ $month }}" placeholder="Month">
        <input type="number" name="year" class="erp-input w-28" value="{{ $year }}" placeholder="Year">
        <button class="erp-btn-secondary erp-btn-sm">Show month</button>
    </form>

    @forelse ($grouped as $label => $items)
        <div class="erp-card mb-4 p-4">
            <h2 class="mb-3 font-semibold text-slate-800">{{ $label }}</h2>
            <table class="erp-table w-full text-sm">
                <thead><tr><th>Date</th><th>Title</th><th>Title (HI)</th><th></th></tr></thead>
                <tbody>
                    @foreach ($items as $holiday)
                        <tr>
                            <td>{{ $holiday->holiday_date->format('d-m-Y') }}</td>
                            <td>{{ $holiday->title }}</td>
                            <td>{{ $holiday->title_hi }}</td>
                            <td class="text-right">
                                @if ($canManage)
                                    <a href="{{ route('holidays.edit', $holiday) }}" class="text-sky-700">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="erp-card p-8 text-center text-slate-500">No holidays for this month.</div>
    @endforelse
@endsection