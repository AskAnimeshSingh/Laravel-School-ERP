@extends('layouts.app')

@section('title', 'Certificates')

@section('content')
    <x-page-hero title="Certificates" subtitle="Issue log and downloads">
        @if ($canIssue)
            <x-slot:actions>
                <a href="{{ route('certificates.create') }}" class="erp-btn-primary erp-btn-sm">+ Issue certificate</a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <form method="GET" class="erp-card mb-4 flex flex-wrap gap-3 p-4">
        <select name="type" class="erp-input">
            <option value="">All types</option>
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="erp-btn-secondary erp-btn-sm">Filter</button>
    </form>

    <div class="erp-card overflow-x-auto">
        <table class="erp-table w-full text-sm">
            <thead>
                <tr>
                    <th>Certificate No</th>
                    <th>Student</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Issued</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($certificates as $certificate)
                    <tr>
                        <td class="font-mono text-xs">{{ $certificate->certificate_no }}</td>
                        <td>{{ $certificate->student?->fullName() }} <span class="text-slate-500">({{ $certificate->student?->admission_no }})</span></td>
                        <td>{{ $types[$certificate->type] ?? $certificate->type }}</td>
                        <td>{{ strtoupper($certificate->status) }}</td>
                        <td>{{ $certificate->issued_on->format('d-m-Y') }}</td>
                        <td><a href="{{ route('certificates.show', $certificate) }}" class="text-sky-700">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">No certificates issued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $certificates->links() }}</div>
@endsection