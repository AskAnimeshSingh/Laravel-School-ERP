@extends('layouts.app')

@section('title', 'Staff attendance')

@section('content')
    <x-page-hero title="Staff attendance" :subtitle="'Today: '.$today" />

    <div class="erp-card mb-4 grid grid-cols-2 gap-2 p-4 text-sm sm:grid-cols-5">
        @foreach (['present', 'absent', 'late', 'leave', 'unmarked'] as $key)
            <div><span class="text-slate-500">{{ ucfirst($key) }}</span><div class="text-lg font-semibold">{{ $summary[$key] }}</div></div>
        @endforeach
    </div>

    <div class="erp-card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr><th class="p-3">Staff</th><th class="p-3">Status</th><th class="p-3">Mark</th></tr>
            </thead>
            <tbody>
                @foreach ($staff as $member)
                    @php $row = $marked->get($member->id); @endphp
                    <tr class="border-t">
                        <td class="p-3">{{ $member->fullName() }}</td>
                        <td class="p-3">{{ $row?->status ?? '—' }}</td>
                        <td class="p-3">
                            <form method="POST" action="{{ route('staff.attendance.store') }}" class="flex gap-1">
                                @csrf
                                <input type="hidden" name="staff_id" value="{{ $member->id }}">
                                <input type="hidden" name="attendance_date" value="{{ $today }}">
                                <select name="status" class="erp-input">
                                    @foreach (['present', 'absent', 'late', 'leave', 'half_day'] as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                                <button class="erp-btn-secondary erp-btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection