@extends('layouts.app')

@section('title', 'Attendance Corrections')

@section('content')
    <x-page-hero title="Attendance Corrections" subtitle="Teacher requests · Principal approve/reject · before/after preserved in audit" />

    <x-data-table :headers="['Student', 'Date', 'Change', 'Reason', 'Status', '']">
        @forelse ($corrections as $correction)
            <tr>
                <td class="font-semibold">{{ $correction->attendance?->student?->fullName() }}</td>
                <td>{{ optional($correction->attendance?->attendance_date)->format('d-m-Y') }}</td>
                <td>
                    <x-status-pill :status="$correction->old_status" />
                    →
                    <x-status-pill :status="$correction->new_status" />
                </td>
                <td class="max-w-xs text-sm text-slate-600">{{ $correction->reason }}</td>
                <td><x-status-pill :status="$correction->status" /></td>
                <td class="text-right">
                    @if ($correction->status === 'pending')
                        @can('attendance.correct.approve')
                            <form method="POST" action="{{ route('attendance.corrections.approve', $correction) }}" class="inline">@csrf<button class="erp-btn-success erp-btn-sm">Approve</button></form>
                            <form method="POST" action="{{ route('attendance.corrections.reject', $correction) }}" class="inline">@csrf<button class="erp-btn-danger erp-btn-sm">Reject</button></form>
                        @else
                            @if(auth()->user()->isManagement() || auth()->user()->hasRole('principal'))
                                <form method="POST" action="{{ route('attendance.corrections.approve', $correction) }}" class="inline">@csrf<button class="erp-btn-success erp-btn-sm">Approve</button></form>
                                <form method="POST" action="{{ route('attendance.corrections.reject', $correction) }}" class="inline">@csrf<button class="erp-btn-danger erp-btn-sm">Reject</button></form>
                            @endif
                        @endcan
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No correction requests.</td></tr>
        @endforelse
        <x-slot:footer>{{ $corrections->links() }}</x-slot:footer>
    </x-data-table>
@endsection
