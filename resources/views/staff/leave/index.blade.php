@extends('layouts.app')

@section('title', 'Leave requests')

@section('content')
    <x-page-hero title="Leave" subtitle="Approval via principal or management">
        @if (auth()->user()->hasPermission('staff.leave.request') || auth()->user()->isManagement())
            <x-slot:actions>
                <a href="{{ route('staff.leave.create') }}" class="erp-btn-primary erp-btn-sm">Apply leave</a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <div class="erp-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="p-3">Staff</th>
                    <th class="p-3">Dates</th>
                    <th class="p-3">Days</th>
                    <th class="p-3">Status</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($leaves as $leave)
                    <tr class="border-t">
                        <td class="p-3">{{ $leave->staff?->fullName() }}</td>
                        <td class="p-3">{{ $leave->starts_on->format('d M') }} – {{ $leave->ends_on->format('d M Y') }}</td>
                        <td class="p-3">{{ $leave->days }}</td>
                        <td class="p-3">{{ $leave->status }}</td>
                        <td class="p-3">
                            @if ($leave->status === 'pending' && (auth()->user()->hasPermission('staff.leave.approve') || auth()->user()->isManagement()))
                                <form method="POST" action="{{ route('staff.leave.approve', $leave) }}" class="inline">@csrf<button class="erp-btn-accent erp-btn-sm">Approve</button></form>
                                <form method="POST" action="{{ route('staff.leave.reject', $leave) }}" class="inline">@csrf<button class="erp-btn-secondary erp-btn-sm">Reject</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $leaves->links() }}</div>
@endsection