@extends('layouts.app')

@section('title', $enquiry->enquiry_no)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div class="flex gap-4">
            @if ($enquiry->photoUrl())
                <img src="{{ $enquiry->photoUrl() }}" alt="Photo" class="h-20 w-20 rounded-xl object-cover ring-1 ring-slate-200">
            @endif
            <div>
                <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">{{ $enquiry->enquiry_no }}</h1>
                <p class="text-sm text-slate-500">{{ $enquiry->displayStudentName() }} · Stage: <strong>{{ str_replace('_', ' ', $enquiry->workflow_stage) }}</strong> · Status: <x-status-pill :status="$enquiry->status" /></p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($enquiry->canEditApplication())
                <a href="{{ route('enquiries.application', ['enquiry' => $enquiry, 'step' => max(2, $enquiry->application_step)]) }}" class="erp-btn-primary text-xs">Continue application</a>
            @endif
            <a href="{{ route('enquiries.index') }}" class="erp-btn-secondary text-xs">Back to list</a>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <section class="erp-card space-y-4 p-4 text-sm xl:col-span-2">
            <h2 class="font-semibold">Application dossier</h2>
            <div class="grid gap-3 md:grid-cols-2">
                <div><div class="text-xs text-slate-500">Source / session</div><div>{{ $enquiry->source }} · {{ $enquiry->academicSession?->name }}</div></div>
                <div><div class="text-xs text-slate-500">DOB / gender</div><div>{{ optional($enquiry->date_of_birth)->format('d-m-Y') }} · {{ $enquiry->gender }}</div></div>
                <div><div class="text-xs text-slate-500">Blood / religion / category</div><div>{{ $enquiry->blood_group ?: '—' }} · {{ $enquiry->religion ?: '—' }} · {{ $enquiry->category ?: '—' }}</div></div>
                <div><div class="text-xs text-slate-500">Aadhaar (last 4)</div><div>{{ $enquiry->aadhaar_last4 ?: '—' }}</div></div>
                <div><div class="text-xs text-slate-500">Class / section</div><div>{{ $enquiry->schoolClass?->name }} {{ $enquiry->section?->name }}</div></div>
                <div><div class="text-xs text-slate-500">Previous school</div><div>{{ $enquiry->previous_school ?: '—' }}</div></div>
                <div class="md:col-span-2"><div class="text-xs text-slate-500">Address</div><div>{{ $enquiry->address }} {{ $enquiry->village_city }} {{ $enquiry->district }} {{ $enquiry->state }} {{ $enquiry->pincode }}</div></div>
            </div>

            <h3 class="font-semibold">Parents &amp; emergency</h3>
            <div class="grid gap-2 md:grid-cols-2">
                <div>Father: {{ $enquiry->father_name ?: '—' }} ({{ $enquiry->father_mobile ?: '—' }})</div>
                <div>Mother: {{ $enquiry->mother_name ?: '—' }} ({{ $enquiry->mother_mobile ?: '—' }})</div>
                <div>Guardian: {{ $enquiry->guardian_name }} ({{ $enquiry->guardian_relation }}) · {{ $enquiry->guardian_mobile }}</div>
                <div>Emergency: {{ $enquiry->emergency_contact_name }} · {{ $enquiry->emergency_contact_mobile }} ({{ $enquiry->emergency_contact_relation }})</div>
            </div>

            <h3 class="font-semibold">Documents ({{ $enquiry->documents->count() }})</h3>
            <ul class="space-y-1">
                @forelse ($enquiry->documents as $doc)
                    <li><a class="text-emerald-700 underline" href="{{ $doc->url() }}" target="_blank">{{ $doc->title ?: $doc->doc_type }}</a>
                        @if ($doc->is_verified)<span class="text-xs text-emerald-600">verified</span>@endif
                    </li>
                @empty
                    <li class="text-slate-500">No documents uploaded.</li>
                @endforelse
            </ul>

            @if ($enquiry->notes)
                <div><div class="text-xs text-slate-500">Notes</div><div>{{ $enquiry->notes }}</div></div>
            @endif

            <div class="pt-2">
                <h3 class="mb-2 font-semibold">Fee estimate for parents</h3>
                <x-fee-estimate-card :estimate="$estimate" />
            </div>

            @if ($enquiry->student)
                <div class="rounded-lg bg-emerald-50 px-3 py-2 text-emerald-800">
                    Admitted as <a class="font-semibold underline" href="{{ route('students.show', $enquiry->student) }}">{{ $enquiry->student->admission_no }}</a>
                </div>
            @endif
        </section>

        <section class="space-y-3">
            <div class="erp-card p-4">
                <h2 class="mb-3 font-semibold">Workflow actions</h2>
                <div class="space-y-2">
                    @if ($enquiry->workflow_stage === \App\Models\Enquiry::STAGE_APPLICATION_SUBMITTED)
                        <form method="POST" action="{{ route('enquiries.office-check', $enquiry) }}">@csrf<button class="erp-btn-secondary w-full text-sm">Office checks details</button></form>
                    @endif
                    @if ($enquiry->workflow_stage === \App\Models\Enquiry::STAGE_OFFICE_CHECKED)
                        <form method="POST" action="{{ route('enquiries.verify-documents', $enquiry) }}">@csrf<button class="erp-btn-secondary w-full text-sm">Documents verified</button></form>
                    @endif
                    @if ($enquiry->workflow_stage === \App\Models\Enquiry::STAGE_DOCUMENTS_VERIFIED)
                        <form method="POST" action="{{ route('enquiries.principal-review', $enquiry) }}">@csrf<button class="erp-btn-secondary w-full text-sm">Send to principal review</button></form>
                    @endif
                    @can('admissions.approve')
                        @if (in_array($enquiry->workflow_stage, [\App\Models\Enquiry::STAGE_PRINCIPAL_REVIEW, \App\Models\Enquiry::STAGE_WAITING_LIST, \App\Models\Enquiry::STAGE_DOCUMENTS_VERIFIED], true))
                            <form method="POST" action="{{ route('enquiries.approve', $enquiry) }}" class="space-y-1">
                                @csrf
                                <textarea name="decision_notes" class="erp-input text-xs" rows="2" placeholder="Approval notes (optional)"></textarea>
                                <button class="erp-btn-primary w-full text-sm">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('enquiries.waiting-list', $enquiry) }}" class="space-y-1">
                                @csrf
                                <textarea name="decision_notes" class="erp-input text-xs" rows="2" placeholder="Waiting list notes"></textarea>
                                <button class="erp-btn-secondary w-full text-sm">Move to waiting list</button>
                            </form>
                            <form method="POST" action="{{ route('enquiries.reject', $enquiry) }}" class="space-y-1">
                                @csrf
                                <textarea name="rejection_reason" class="erp-input text-xs" rows="2" placeholder="Rejection reason" required></textarea>
                                <button class="erp-btn w-full bg-rose-600 text-sm text-white hover:bg-rose-700">Reject</button>
                            </form>
                        @endif
                    @endcan

                    @if ($enquiry->canAdmit())
                        <div class="border-t border-slate-100 pt-2">
                            <h3 class="text-sm font-semibold">Admit student</h3>
                            <form method="POST" action="{{ route('admissions.store', $enquiry) }}" class="mt-2 space-y-2">
                                @csrf
                                <select name="section_id" class="erp-input text-sm">
                                    <option value="">Section (optional)</option>
                                    @foreach ($sections as $section)
                                        <option value="{{ $section->id }}" @selected($enquiry->section_id == $section->id)>{{ $section->name }}</option>
                                    @endforeach
                                </select>
                                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="create_parent_login" value="1" checked> Create parent login</label>
                                <button class="erp-btn-primary w-full text-sm">Generate admission no. &amp; admit</button>
                            </form>
                        </div>
                    @endif

                    @if (auth()->user()?->isManagement() && ! $enquiry->student_id && $enquiry->status !== 'rejected')
                        <form method="POST" action="{{ route('enquiries.admit-override', $enquiry) }}" class="border-t border-amber-200 pt-2">
                            @csrf
                            <p class="mb-1 text-xs text-amber-800">Management override admit</p>
                            <button class="erp-btn w-full border border-amber-400 bg-amber-50 text-xs text-amber-900">Force admit</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="erp-card p-4">
                <h2 class="mb-2 font-semibold">Timeline</h2>
                <ol class="space-y-2 text-xs">
                    @foreach ($timeline as $event)
                        <li class="flex gap-2 border-l-2 pl-2 {{ $event['at'] ? 'border-emerald-400' : 'border-slate-200 text-slate-400' }}">
                            <div>
                                <div class="font-medium">{{ $event['label'] }}</div>
                                @if ($event['at'])
                                    <div class="text-slate-500">{{ $event['at']->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}@if ($event['by']) · {{ $event['by'] }}@endif</div>
                                @else
                                    <div>Pending</div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </div>
@endsection