@extends('layouts.app')

@section('title', 'Enquiries')

@section('content')
    <x-page-hero title="Admission Enquiries" subtitle="Lead pipeline only — walk-in / phone / form interest. Not the student register.">
        <x-slot:actions>
            <a href="{{ route('enquiries.create', ['step' => 1]) }}" class="erp-btn-accent erp-btn-sm">+ Register full application</a>
            @if (auth()->user()->hasPermission('imports.run'))
                <a href="{{ route('imports.create', ['module' => 'enquiries']) }}" class="erp-btn-secondary erp-btn-sm">Import enquiries CSV</a>
            @endif
            <a href="{{ route('students.index') }}" class="erp-btn-secondary erp-btn-sm">Student directory</a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mb-4 grid gap-3 md:grid-cols-2">
        <div class="erp-card border-l-4 border-emerald-600 p-4">
            <div class="text-xs font-bold uppercase tracking-wide text-emerald-700">Direct admission</div>
            <p class="mt-1 text-sm text-slate-600">Seat already confirmed (docs + fee / transfer-in). Creates permanent admission no. immediately — no enquiry step.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @canany(['students.create', 'admissions.approve'])
                    <a href="{{ route('students.create') }}" class="erp-btn-primary erp-btn-sm">+ Admit one student</a>
                @endcanany
                @if (auth()->user()->hasPermission('imports.run'))
                    <a href="{{ route('imports.create', ['module' => 'students']) }}" class="erp-btn-secondary erp-btn-sm">Bulk admit (CSV)</a>
                @endif
            </div>
        </div>
        <div class="erp-card border-l-4 border-amber-500 p-4">
            <div class="text-xs font-bold uppercase tracking-wide text-amber-700">Enquiry → admit (this page)</div>
            <p class="mt-1 text-sm text-slate-600">Interest / follow-up only. Convert from <strong>Open</strong> on an enquiry after review — then permanent admission no. is issued.</p>
            <p class="mt-2 text-xs text-slate-500">Typical India flow: Enquiry → visit/docs → offer → fee → Admit.</p>
        </div>
    </div>

    <x-data-table :headers="['Enquiry', 'Student', 'Class', 'Guardian', 'Status', '']">
        <x-slot:toolbar>
            <form class="flex flex-wrap gap-2">
                <input name="q" value="{{ request('q') }}" class="erp-input max-w-xs" placeholder="Name, enquiry no, mobile">
                <select name="status" class="erp-input max-w-[180px]">
                    <option value="">All statuses</option>
                    @foreach (['new','under_review','approved','waiting_list','rejected','admitted'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_',' ', $status) }}</option>
                    @endforeach
                </select>
                <button class="erp-btn-primary erp-btn-sm">Filter</button>
            </form>
            <div class="text-xs font-semibold text-slate-500">Pipeline view</div>
        </x-slot:toolbar>

        @forelse ($enquiries as $enquiry)
            <tr>
                <td class="font-mono text-xs font-semibold">{{ $enquiry->enquiry_no }}</td>
                <td class="font-semibold">{{ $enquiry->student_name }}</td>
                <td>{{ $enquiry->schoolClass?->name }}</td>
                <td>
                    <div>{{ $enquiry->guardian_name }}</div>
                    <div class="text-xs text-slate-500">{{ $enquiry->guardian_mobile }}</div>
                </td>
                <td><x-status-pill :status="$enquiry->status" /></td>
                <td class="text-right space-x-1">
                    <a class="erp-btn-secondary erp-btn-sm" href="{{ route('enquiries.show', $enquiry) }}">Workbench</a>
                    @if ($enquiry->canEditApplication())
                        <a class="erp-btn-secondary erp-btn-sm" href="{{ route('enquiries.application', ['enquiry' => $enquiry, 'step' => max(2, (int) $enquiry->application_step)]) }}">Continue wizard</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No enquiries yet.</td></tr>
        @endforelse

        <x-slot:footer>{{ $enquiries->links() }}</x-slot:footer>
    </x-data-table>
@endsection
