@extends('layouts.app')

@section('title', __('Attendance'))

@section('content')
    @include('portal._header', ['title' => 'Attendance'])

    @if ($child)
        @php $attended = $rows->whereIn('status', ['present', 'late'])->count(); @endphp
        <p class="erp-card mb-3 p-4 text-sm">{{ __('This session') }}: <strong>{{ $rows->count() ? round($attended / $rows->count() * 100, 1).'%' : '—' }}</strong> ({{ $attended }} / {{ $rows->count() }} {{ __('days') }})</p>
        <x-data-table :headers="[__('Date'), __('Status')]">
            @forelse ($rows as $row)
                <tr><td>{{ $row->attendance_date->format('d-m-Y') }}</td><td><x-status-pill :status="$row->status" /></td></tr>
            @empty
                <tr><td colspan="2" class="px-4 py-8 text-center text-slate-500">{{ __('Nothing to show yet.') }}</td></tr>
            @endforelse
        </x-data-table>
    @endif
@endsection
