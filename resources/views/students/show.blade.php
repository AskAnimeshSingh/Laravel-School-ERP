@extends('layouts.app')

@section('title', $student->admission_no)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-4">
            @if ($student->photoUrl())
                <img src="{{ $student->photoUrl() }}" alt="Photo" class="h-20 w-20 rounded-xl object-cover ring-1 ring-slate-200">
            @else
                <div class="flex h-20 w-20 items-center justify-center rounded-xl bg-slate-200 text-xl font-bold text-slate-600">{{ strtoupper(substr($student->first_name, 0, 1)) }}</div>
            @endif
            <div>
                <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">{{ $student->fullName() }}</h1>
                <p class="text-sm text-slate-500">{{ $student->admission_no }} · {{ $student->schoolClass?->name }} {{ $student->section?->name }} · {{ $student->academicSession?->name }} · {{ $student->status }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('fees.ledger.view')<a href="{{ route('fees.ledger.show', $student) }}" class="erp-btn-secondary text-xs">Fee ledger</a>@endcan
            @can('certificates.issue')
                <a href="{{ route('certificates.create', ['student_id' => $student->id, 'type' => 'id_card']) }}" class="erp-btn-secondary text-xs">Generate ID card</a>
            @endcan
            @can('students.update')<a href="{{ route('students.edit', $student) }}" class="erp-btn-secondary text-xs">Edit permitted fields</a>@endcan
            @can('students.update')
                @if ($student->status === 'active')
                    <form method="POST" action="{{ route('students.inactive', $student) }}">@csrf<button type="submit" class="erp-btn-secondary text-xs">Mark inactive</button></form>
                @endif
            @endcan
            @can('students.archive')
                @if (! $student->isArchived())
                    <form method="POST" action="{{ route('students.archive', $student) }}">@csrf<button type="submit" class="erp-btn-secondary text-xs" data-confirm-archive>Archive</button></form>
                @endif
            @endcan
        </div>
    </div>

    @php
        $tabs = [
            'profile' => 'Profile',
            'guardians' => 'Guardians',
            'documents' => 'Documents',
            'academic' => 'Academic history',
            'attendance' => 'Attendance',
            'fees' => 'Fee history',
            'exams' => 'Exams',
            'scholarships' => 'Scholarships',
            'transfer' => 'Transfer / withdrawal',
            'corrections' => 'Sensitive corrections',
            'history' => 'Audit history',
        ];
    @endphp

    <nav class="mb-4 flex flex-wrap gap-1 border-b border-slate-200 text-sm">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('students.show', ['student' => $student, 'tab' => $key]) }}"
               class="rounded-t-lg px-3 py-2 {{ $tab === $key ? 'bg-white font-semibold text-emerald-800 ring-1 ring-slate-200' : 'text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'profile')
        <section class="erp-card grid gap-3 p-4 text-sm md:grid-cols-2">
            <div><div class="text-xs text-slate-500">Admission number</div><div class="font-mono font-semibold">{{ $student->admission_no }}</div></div>
            <div><div class="text-xs text-slate-500">Admission date</div><div>{{ optional($student->admission_date)->format('d-m-Y') ?: '—' }}</div></div>
            <div><div class="text-xs text-slate-500">DOB</div><div>{{ optional($student->date_of_birth)->format('d-m-Y') ?: '—' }}</div></div>
            <div><div class="text-xs text-slate-500">Gender</div><div>{{ $student->gender ?: '—' }}</div></div>
            <div><div class="text-xs text-slate-500">Class / section</div><div>{{ $student->schoolClass?->name }} {{ $student->section?->name }}</div></div>
            <div><div class="text-xs text-slate-500">Academic session</div><div>{{ $student->academicSession?->name ?: '—' }}</div></div>
            <div><div class="text-xs text-slate-500">Blood / religion / category</div><div>{{ $student->blood_group ?: '—' }} · {{ $student->religion ?: '—' }} · {{ $student->category ?: '—' }}</div></div>
            <div><div class="text-xs text-slate-500">Aadhaar (last 4)</div><div>{{ $student->aadhaar_last4 ?: '—' }}</div></div>
            <div class="md:col-span-2"><div class="text-xs text-slate-500">Address</div><div>{{ trim($student->address_line.' '.$student->village_city.' '.$student->district.' '.$student->state.' '.$student->pincode) ?: '—' }}</div></div>
            <div class="md:col-span-2"><div class="text-xs text-slate-500">Emergency contact</div><div>{{ $student->emergency_contact_name ?: '—' }} · {{ $student->emergency_contact_mobile }} ({{ $student->emergency_contact_relation }})</div></div>
            <div><div class="text-xs text-slate-500">Previous school</div><div>{{ $student->previous_school ?: '—' }}</div></div>
            <div><div class="text-xs text-slate-500">Status</div><div>{{ $student->status }}</div></div>
        </section>

        @can('students.update')
            <form method="POST" action="{{ route('students.promote', $student) }}" class="erp-card mt-4 grid max-w-3xl gap-3 p-4 md:grid-cols-3">
                @csrf
                <h2 class="md:col-span-3 font-semibold">Promote / change class-section</h2>
                <p class="md:col-span-3 text-xs text-slate-500">Creates a new enrollment record; previous class history is kept.</p>
                <div>
                    <x-form.label :required="true">Target session</x-form.label>
                    <select name="academic_session_id" class="erp-input" required>
                        @foreach (\App\Models\AcademicSession::query()->orderByDesc('starts_on')->get() as $session)
                            <option value="{{ $session->id }}" @selected($session->id === $student->academic_session_id)>{{ $session->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-form.label :required="true">Target class</x-form.label>
                    <select name="school_class_id" class="erp-input" required>
                        @foreach (\App\Models\SchoolClass::query()->orderBy('sort_order')->get() as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-form.label>Target section</x-form.label>
                    <select name="section_id" class="erp-input">
                        <option value="">—</option>
                        @foreach (\App\Models\Section::query()->with('schoolClass')->orderBy('name')->get() as $section)
                            <option value="{{ $section->id }}">{{ $section->schoolClass?->name }}-{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <button class="erp-btn-primary text-sm">Promote student</button>
                </div>
            </form>
        @endcan
    @endif

    @if (session('temporary_password'))
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm" role="alert">
            Temporary password: <code class="select-all text-base font-bold">{{ session('temporary_password') }}</code> — shown once. The parent must change it at first sign-in.
        </div>
    @endif

    @if ($tab === 'guardians')
        <section class="erp-card space-y-2 p-4 text-sm">
            @forelse ($student->guardians as $guardian)
                <div class="rounded-lg border border-slate-100 px-3 py-2">
                    <div class="font-medium">{{ $guardian->name }} ({{ $guardian->relation }}) @if($guardian->pivot->is_primary)<span class="text-xs text-emerald-700">primary</span>@endif</div>
                    <div class="text-xs text-slate-500">Mobile: {{ $guardian->mobile }} · Email: {{ $guardian->email ?: '—' }}</div>
                    @can('students.update')
                        <form method="POST" action="{{ route('students.guardians.login', [$student, $guardian]) }}" class="mt-2">
                            @csrf
                            <button class="erp-btn-secondary erp-btn-sm">{{ $guardian->user ? 'Reset parent password ('.$guardian->user->email.')' : 'Create parent sign-in' }}</button>
                        </form>
                    @endcan
                </div>
            @empty
                <p class="text-slate-500">No guardians linked.</p>
            @endforelse
        </section>
    @endif

    @if ($tab === 'documents')
        <section class="grid gap-4 md:grid-cols-2">
            @can('students.update')
                <form method="POST" action="{{ route('students.documents.store', $student) }}" enctype="multipart/form-data" class="erp-card space-y-2 p-4">
                    @csrf
                    <x-form.label :required="true">Doc type</x-form.label>
                    <input name="doc_type" class="erp-input" placeholder="birth_certificate / aadhaar / tc" required>
                    <x-form.label>Title</x-form.label>
                    <input name="title" class="erp-input" placeholder="Optional title">
                    <x-form.label :required="true">File</x-form.label>
                    <input type="file" name="document" class="erp-input" required>
                    <button class="erp-btn-primary w-full">Upload</button>
                </form>
            @endcan
            <div class="erp-card space-y-2 p-4 text-sm">
                @forelse ($student->documents as $doc)
                    <a class="block underline" href="{{ $doc->url() }}" target="_blank">{{ $doc->title ?: $doc->doc_type }}</a>
                @empty
                    <p class="text-slate-500">No documents.</p>
                @endforelse
            </div>
        </section>
    @endif

    @if ($tab === 'academic')
        <section class="erp-card overflow-x-auto p-4 text-sm">
            <table class="w-full text-left">
                <thead>
                    <tr class="text-xs uppercase text-slate-500">
                        <th class="py-2">Session</th>
                        <th>Class</th>
                        <th>Section</th>
                        <th>Status</th>
                        <th>Enrolled on</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($student->enrollments->sortByDesc('enrolled_on') as $enrollment)
                        <tr class="border-t border-slate-100">
                            <td class="py-2">{{ $enrollment->academicSession?->name }}</td>
                            <td>{{ $enrollment->schoolClass?->name }}</td>
                            <td>{{ $enrollment->section?->name ?: '—' }}</td>
                            <td>{{ $enrollment->status }}</td>
                            <td>{{ optional($enrollment->enrolled_on)->format('d-m-Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-slate-500">No enrollment history yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endif

    @if ($tab === 'attendance')
        <section class="erp-card p-4 text-sm text-slate-600">
            Attendance history lives in the attendance module.
            <a class="underline" href="{{ route('attendance.index', ['school_class_id' => $student->school_class_id, 'section_id' => $student->section_id]) }}">Open attendance register</a>
        </section>
    @endif

    @if ($tab === 'fees')
        <section class="erp-card space-y-2 p-4 text-sm">
            @forelse ($student->feeAccounts as $account)
                <div>{{ $account->feePlan?->name ?? 'Fee account' }} · {{ $account->status }}</div>
            @empty
                <p class="text-slate-500">No fee account yet. Admission fee invoice is generated when a published plan exists for class/session.</p>
            @endforelse
            @can('fees.ledger.view')<a href="{{ route('fees.ledger.show', $student) }}" class="erp-btn-secondary mt-2 inline-block text-xs">Open ledger</a>@endcan
        </section>
    @endif

    @if ($tab === 'exams')
        <section class="erp-card p-4 text-sm text-slate-600">
            Examination history appears when marks are published on report cards.
            @can('exams.view')
                <a class="underline" href="{{ route('exams.index') }}">Open exams</a>
            @endcan
        </section>
    @endif

    @if ($tab === 'scholarships')
        <section class="erp-card space-y-2 p-4 text-sm">
            @forelse ($scholarships as $item)
                <div class="rounded border border-slate-100 px-3 py-2">
                    <div class="font-medium">Scholarship · ₹{{ number_format((float) $item->amount, 2) }}</div>
                    <div class="text-xs text-slate-500">{{ $item->status }} · {{ $item->reason ?: '—' }}</div>
                </div>
            @empty
                <p class="text-slate-500">No scholarship history.</p>
            @endforelse
        </section>
    @endif

    @if ($tab === 'transfer')
        <section class="grid gap-4 lg:grid-cols-2">
            <div class="erp-card space-y-2 p-4 text-sm">
                <h2 class="font-semibold">Current transfer / withdrawal details</h2>
                <div>Status: {{ $student->status }}</div>
                <div>Withdrawal date: {{ optional($student->withdrawal_date)->format('d-m-Y') ?: '—' }}</div>
                <div>Reason: {{ $student->withdrawal_reason ?: '—' }}</div>
                <div>Transfer to: {{ $student->transfer_to_school ?: '—' }}</div>
            </div>
            @can('students.update')
                @if (! in_array($student->status, ['withdrawn'], true))
                    <form method="POST" action="{{ route('students.withdraw', $student) }}" class="erp-card space-y-2 p-4 text-sm">
                        @csrf
                        <h2 class="font-semibold">Initiate withdrawal / transfer</h2>
                        <div>
                            <x-form.label :required="true">Withdrawal date</x-form.label>
                            <input type="text" name="withdrawal_date" class="erp-input js-datepicker" required autocomplete="off">
                        </div>
                        <div>
                            <x-form.label :required="true">Reason</x-form.label>
                            <input name="withdrawal_reason" class="erp-input" required>
                        </div>
                        <div>
                            <x-form.label>Transfer to school</x-form.label>
                            <input name="transfer_to_school" class="erp-input">
                        </div>
                        <button class="erp-btn-secondary w-full">Record withdrawal</button>
                    </form>
                @endif
            @endcan
        </section>
    @endif

    @if ($tab === 'corrections')
        <section class="grid gap-4 lg:grid-cols-2">
            @can('students.update')
                <form method="POST" action="{{ route('students.corrections.store', $student) }}" enctype="multipart/form-data" class="erp-card space-y-2 p-4 text-sm">
                    @csrf
                    <h2 class="font-semibold">Request sensitive correction</h2>
                    <p class="text-xs text-slate-500">Principal verifies; management approval required for designated identity fields.</p>
                    <div>
                        <x-form.label :required="true">Field</x-form.label>
                        <select name="field_key" class="erp-input" required>
                            @foreach ($sensitiveFields as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-form.label :required="true">Proposed new value</x-form.label>
                        <input name="new_value" class="erp-input" required>
                    </div>
                    <div>
                        <x-form.label :required="true">Reason</x-form.label>
                        <textarea name="reason" class="erp-input" rows="3" required></textarea>
                    </div>
                    <div>
                        <x-form.label>Supporting document</x-form.label>
                        <input type="file" name="supporting_document" class="erp-input" accept=".pdf,image/*">
                    </div>
                    <button class="erp-btn-primary w-full">Submit request</button>
                </form>
            @endcan
            <div class="erp-card space-y-2 p-4 text-sm">
                @forelse ($student->correctionRequests as $req)
                    <div class="rounded border border-slate-100 p-2">
                        <div class="font-medium">{{ $req->field_key }}: {{ $req->old_value }} → {{ $req->new_value }}</div>
                        <div class="text-xs text-slate-500">{{ $req->status }} · {{ $req->requester?->name }} · {{ $req->reason }}</div>
                        @if ($req->document_path)
                            <a class="text-xs underline" href="{{ asset($req->document_path) }}" target="_blank">Supporting document</a>
                        @endif
                        @can('admissions.approve')
                            @if ($req->status === 'pending')
                                <form method="POST" action="{{ route('students.corrections.approve', [$student, $req]) }}" class="mt-1">
                                    @csrf
                                    <button class="text-xs text-emerald-700 underline">Verify &amp; apply</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                @empty
                    <p class="text-slate-500">No correction requests.</p>
                @endforelse
            </div>
        </section>
    @endif

    @if ($tab === 'history')
        <section class="erp-card space-y-2 p-4 text-sm">
            @forelse ($auditLogs as $log)
                <div class="rounded border border-slate-100 px-3 py-2">
                    <div class="font-medium">{{ $log->action }} · {{ $log->module }}</div>
                    <div class="text-xs text-slate-500">{{ optional($log->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
                    @if ($log->old_values || $log->new_values)
                        <div class="mt-1 grid gap-2 text-xs md:grid-cols-2">
                            <pre class="overflow-x-auto rounded bg-slate-50 p-2">{{ json_encode($log->old_values, JSON_PRETTY_PRINT) }}</pre>
                            <pre class="overflow-x-auto rounded bg-emerald-50 p-2">{{ json_encode($log->new_values, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-slate-500">No audit history yet.</p>
            @endforelse
        </section>
    @endif
@endsection
