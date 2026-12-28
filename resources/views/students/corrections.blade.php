@extends('layouts.app')

@section('title', 'Correction requests')

@section('content')
    <x-page-hero title="Correction requests" subtitle="Changes to official records waiting for verification">
        <x-slot:actions><a href="{{ route('students.index') }}" class="erp-btn-secondary erp-btn-sm">Students</a></x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Student', 'Field', 'Now', 'Asked for', 'Reason', 'By', '']">
        @forelse ($corrections as $correction)
            <tr>
                <td><a class="underline" href="{{ route('students.show', $correction->student) }}">{{ $correction->student->fullName() }}</a></td>
                <td>{{ str_replace('_', ' ', $correction->field_key) }} @if ($correction->requires_management)<span class="text-xs text-amber-700">· management</span>@endif</td>
                <td>{{ $correction->old_value }}</td>
                <td class="font-semibold">{{ $correction->new_value }}</td>
                <td>{{ $correction->reason }}</td>
                <td>{{ $correction->requester?->name }}</td>
                <td class="text-right">
                    <div class="flex justify-end gap-1">
                        @if (auth()->user()->isManagement() || (! $correction->requires_management && $correction->requested_by !== auth()->id()))
                            <form method="POST" action="{{ route('students.corrections.approve', [$correction->student, $correction]) }}">@csrf<button class="erp-btn-primary erp-btn-sm">Apply</button></form>
                            <form method="POST" action="{{ route('students.corrections.reject', [$correction->student, $correction]) }}">@csrf<button class="erp-btn-danger erp-btn-sm">Reject</button></form>
                        @else
                            <span class="text-xs text-slate-500">Awaiting management</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Nothing is waiting.</td></tr>
        @endforelse
        <x-slot:footer>{{ $corrections->links() }}</x-slot:footer>
    </x-data-table>
@endsection
