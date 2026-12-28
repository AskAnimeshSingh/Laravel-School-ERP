@extends('layouts.app')

@section('title', 'Student leave')

@section('content')
    <x-page-hero title="Student leave requests" subtitle="Sent by parents">
        <x-slot:actions><a href="{{ route('attendance.index') }}" class="erp-btn-secondary erp-btn-sm">Attendance</a></x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Student', 'Class', 'Dates', 'Reason', 'Status', '']">
        @forelse ($leaves as $leave)
            <tr>
                <td>{{ $leave->student?->fullName() }}</td>
                <td>{{ $leave->student?->schoolClass?->name }} {{ $leave->student?->section?->name }}</td>
                <td class="whitespace-nowrap">{{ $leave->starts_on->format('d-m-Y') }} → {{ $leave->ends_on->format('d-m-Y') }}</td>
                <td>{{ $leave->reason }}</td>
                <td><x-status-pill :status="$leave->status" /></td>
                <td class="text-right">
                    @if ($leave->status === 'pending' && auth()->user()->hasPermission('attendance.mark'))
                        <form method="POST" action="{{ route('attendance.leaves.decide', $leave) }}" class="flex justify-end gap-1">
                            @csrf
                            <button name="decision" value="approved" class="erp-btn-primary erp-btn-sm">Approve</button>
                            <button name="decision" value="rejected" class="erp-btn-danger erp-btn-sm">Reject</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No leave requests.</td></tr>
        @endforelse
        <x-slot:footer>{{ $leaves->links() }}</x-slot:footer>
    </x-data-table>
@endsection
