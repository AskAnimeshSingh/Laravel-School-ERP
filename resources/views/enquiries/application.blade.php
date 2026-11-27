@extends('layouts.app')

@section('title', $enquiry->enquiry_no.' — application')

@section('content')
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">{{ $enquiry->enquiry_no }}</h1>
            <p class="text-sm text-slate-500">Multi-step admission application · {{ $enquiry->displayStudentName() ?: 'Applicant details pending' }}</p>
            <p class="mt-1 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> marks mandatory fields.</p>
        </div>
        <a href="{{ route('enquiries.show', $enquiry) }}" class="erp-btn-secondary text-xs">Application workbench</a>
    </div>

    @include('enquiries._wizard_steps', ['step' => $step, 'enquiry' => $enquiry])

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => $step]) }}" enctype="multipart/form-data" class="erp-card max-w-4xl space-y-4 p-5">
        @csrf

        @if ($step === 2)
            <h2 class="text-lg font-semibold">Register applicant</h2>
            <p class="text-sm text-slate-500">Provide either split name fields or a single full name.</p>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <x-form.label :required="true">First name</x-form.label>
                    <input name="first_name" class="erp-input" value="{{ old('first_name', $enquiry->first_name) }}">
                </div>
                <div>
                    <x-form.label>Middle name</x-form.label>
                    <input name="middle_name" class="erp-input" value="{{ old('middle_name', $enquiry->middle_name) }}">
                </div>
                <div>
                    <x-form.label>Last name</x-form.label>
                    <input name="last_name" class="erp-input" value="{{ old('last_name', $enquiry->last_name) }}">
                </div>
            </div>
            <div>
                <x-form.label>Or full name (single field)</x-form.label>
                <input name="student_name" class="erp-input" value="{{ old('student_name', $enquiry->student_name === 'Draft applicant' ? '' : $enquiry->student_name) }}">
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-form.label :required="true">Date of birth</x-form.label>
                    <input type="text" name="date_of_birth" class="erp-input js-datepicker" value="{{ old('date_of_birth', optional($enquiry->date_of_birth)->format('Y-m-d')) }}" required autocomplete="off">
                </div>
                <div>
                    <x-form.label :required="true">Gender</x-form.label>
                    <select name="gender" class="erp-input" required>
                        <option value="">Select</option>
                        @foreach (['male','female','other'] as $g)
                            <option value="{{ $g }}" @selected(old('gender', $enquiry->gender) === $g)>{{ ucfirst($g) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-form.label>Blood group</x-form.label>
                    <input name="blood_group" class="erp-input" value="{{ old('blood_group', $enquiry->blood_group) }}">
                </div>
                <div>
                    <x-form.label>Religion</x-form.label>
                    <input name="religion" class="erp-input" value="{{ old('religion', $enquiry->religion) }}">
                </div>
                <div>
                    <x-form.label>Category</x-form.label>
                    <input name="category" class="erp-input" value="{{ old('category', $enquiry->category) }}" placeholder="General / OBC / SC / ST">
                </div>
                <div>
                    <x-form.label>Aadhaar (last 4)</x-form.label>
                    <input name="aadhaar_last4" maxlength="4" class="erp-input" value="{{ old('aadhaar_last4', $enquiry->aadhaar_last4) }}">
                </div>
            </div>
            <div>
                <x-form.label>Previous school</x-form.label>
                <input name="previous_school" class="erp-input" value="{{ old('previous_school', $enquiry->previous_school) }}">
            </div>
            <div>
                <x-form.label>Applicant photograph</x-form.label>
                <input type="file" name="photo" class="erp-input" accept="image/*">
                @if ($enquiry->photoUrl())
                    <p class="mt-1 text-xs text-slate-500">Current: <a class="underline" href="{{ $enquiry->photoUrl() }}" target="_blank">view</a></p>
                @endif
            </div>
        @endif

        @if ($step === 3)
            <h2 class="text-lg font-semibold">Parent / guardian information</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-form.label>Father name</x-form.label>
                    <input name="father_name" class="erp-input" value="{{ old('father_name', $enquiry->father_name) }}">
                </div>
                <div>
                    <x-form.label>Father mobile</x-form.label>
                    <input name="father_mobile" class="erp-input" value="{{ old('father_mobile', $enquiry->father_mobile) }}" inputmode="tel">
                </div>
                <div>
                    <x-form.label>Mother name</x-form.label>
                    <input name="mother_name" class="erp-input" value="{{ old('mother_name', $enquiry->mother_name) }}">
                </div>
                <div>
                    <x-form.label>Mother mobile</x-form.label>
                    <input name="mother_mobile" class="erp-input" value="{{ old('mother_mobile', $enquiry->mother_mobile) }}" inputmode="tel">
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-form.label :required="true">Primary guardian name</x-form.label>
                    <input name="guardian_name" class="erp-input" value="{{ old('guardian_name', $enquiry->guardian_name) }}" required>
                </div>
                <div>
                    <x-form.label :required="true">Primary guardian mobile</x-form.label>
                    <input name="guardian_mobile" class="erp-input" value="{{ old('guardian_mobile', $enquiry->guardian_mobile) }}" required inputmode="tel">
                </div>
                <div>
                    <x-form.label>Guardian email</x-form.label>
                    <input type="email" name="guardian_email" class="erp-input" value="{{ old('guardian_email', $enquiry->guardian_email) }}">
                </div>
                <div>
                    <x-form.label :required="true">Relation</x-form.label>
                    <select name="guardian_relation" class="erp-input" required>
                        @foreach (['father','mother','guardian','uncle','aunt','grandparent'] as $rel)
                            <option value="{{ $rel }}" @selected(old('guardian_relation', $enquiry->guardian_relation ?: 'father') === $rel)>{{ ucfirst($rel) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <h3 class="pt-2 text-sm font-semibold text-slate-700">Emergency contact</h3>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <x-form.label :required="true">Name</x-form.label>
                    <input name="emergency_contact_name" class="erp-input" value="{{ old('emergency_contact_name', $enquiry->emergency_contact_name) }}" required>
                </div>
                <div>
                    <x-form.label :required="true">Mobile</x-form.label>
                    <input name="emergency_contact_mobile" class="erp-input" value="{{ old('emergency_contact_mobile', $enquiry->emergency_contact_mobile) }}" required inputmode="tel">
                </div>
                <div>
                    <x-form.label :required="true">Relation</x-form.label>
                    <input name="emergency_contact_relation" class="erp-input" value="{{ old('emergency_contact_relation', $enquiry->emergency_contact_relation) }}" required>
                </div>
            </div>
        @endif

        @if ($step === 4)
            <h2 class="text-lg font-semibold">Academic session, class &amp; section</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-form.label :required="true">Academic session</x-form.label>
                    <select name="academic_session_id" class="erp-input" required>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}" @selected(old('academic_session_id', $enquiry->academic_session_id) == $session->id)>{{ $session->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-form.label :required="true">Class sought</x-form.label>
                    <select name="school_class_id" id="wizard-class" class="erp-input" required>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected(old('school_class_id', $enquiry->school_class_id) == $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-form.label>Section preference</x-form.label>
                    <select name="section_id" id="wizard-section" class="erp-input">
                        <option value="">— Optional —</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" data-class="{{ $section->school_class_id }}" data-session="{{ $section->academic_session_id }}" @selected(old('section_id', $enquiry->section_id) == $section->id)>{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <x-form.label :required="true">Address line</x-form.label>
                <textarea name="address" class="erp-input" rows="2" required>{{ old('address', $enquiry->address) }}</textarea>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-form.label>Village / city</x-form.label>
                    <input name="village_city" class="erp-input" value="{{ old('village_city', $enquiry->village_city) }}">
                </div>
                <div>
                    <x-form.label>District</x-form.label>
                    <input name="district" class="erp-input" value="{{ old('district', $enquiry->district) }}">
                </div>
                <div>
                    <x-form.label>State</x-form.label>
                    <input name="state" class="erp-input" value="{{ old('state', $enquiry->state) }}">
                </div>
                <div>
                    <x-form.label>PIN code</x-form.label>
                    <input name="pincode" class="erp-input" value="{{ old('pincode', $enquiry->pincode) }}" inputmode="numeric">
                </div>
            </div>

            <div>
                <h3 class="mb-2 text-sm font-semibold text-slate-800">Parent fee estimate (for school visit quote)</h3>
                <div id="wizard-fee-estimate">
                    <x-fee-estimate-card
                        :estimate="$estimate"
                        :selectable-optional="true"
                        :selected-optional="old('optional_fee_head_ids', $enquiry->fee_estimate_snapshot['selected_optional_head_ids'] ?? [])"
                    />
                </div>
                <p class="mt-2 text-xs text-slate-500">Changing class/session reloads the published plan. Tick optional add-ons the parent wants included at admission.</p>
            </div>

            <script>
                (function () {
                    const classSel = document.getElementById('wizard-class');
                    const sectionSel = document.getElementById('wizard-section');
                    const sessionSel = document.querySelector('select[name="academic_session_id"]');
                    const estimateBox = document.getElementById('wizard-fee-estimate');
                    const base = (document.querySelector('meta[name="app-base"]')?.content || '').replace(/\/$/, '');

                    function filter() {
                        const cid = classSel?.value;
                        const sid = sessionSel?.value;
                        sectionSel?.querySelectorAll('option').forEach((opt) => {
                            if (!opt.value) { return; }
                            const classOk = opt.dataset.class === cid;
                            const sessionOk = !opt.dataset.session || opt.dataset.session === sid;
                            opt.hidden = !(classOk && sessionOk);
                        });
                    }

                    async function refreshEstimate() {
                        if (!classSel?.value || !sessionSel?.value || !estimateBox) return;
                        const url = `${base}/fees/estimate/json?school_class_id=${encodeURIComponent(classSel.value)}&academic_session_id=${encodeURIComponent(sessionSel.value)}`;
                        try {
                            const res = await fetch(url, { headers: { Accept: 'application/json' } });
                            if (!res.ok) return;
                            const json = await res.json();
                            const e = json.estimate || {};
                            if (!e.available) {
                                estimateBox.innerHTML = `<div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">${e.message || 'No published plan.'}</div>`;
                                return;
                            }
                            const fixed = (e.fixed_lines || []).map((l) => `<li class="flex justify-between gap-2 border-b border-slate-100 py-1"><span>${l.name}${l.is_one_time ? ' <span class="text-xs text-slate-400">(one-time)</span>' : ''}</span><span class="font-medium">₹${Number(l.amount).toFixed(2)}</span></li>`).join('') || '<li class="text-slate-500">No fixed lines.</li>';
                            const optional = (e.optional_lines || []).map((l) => `<li class="flex items-start justify-between gap-2 border-b border-slate-100 py-1"><label class="flex flex-1 items-start gap-2"><input type="checkbox" name="optional_fee_head_ids[]" value="${l.head_id}" class="mt-1"><span>${l.name}</span></label><span class="font-medium">₹${Number(l.amount).toFixed(2)}</span></li>`).join('') || '<li class="text-slate-500">No optional add-ons.</li>';
                            estimateBox.innerHTML = `<div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm"><div class="flex flex-wrap items-start justify-between gap-2"><div><h3 class="font-semibold text-slate-900">Year fee estimate</h3><p class="text-xs text-slate-500">${e.class_name || ''} · ${e.session_name || ''} · ${e.plan_name || ''}</p></div><div class="text-right"><div class="text-xs uppercase tracking-wide text-slate-500">Fixed year total</div><div class="text-xl font-bold text-emerald-800">₹${Number(e.fixed_year_total || 0).toFixed(2)}</div></div></div><div class="mt-4 grid gap-4 md:grid-cols-2"><div><h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Fixed / compulsory</h4><ul class="mt-2 space-y-1 text-sm">${fixed}</ul></div><div><h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Non-fixed / optional</h4><ul class="mt-2 space-y-1 text-sm">${optional}</ul></div></div></div>`;
                        } catch (err) {
                            console.warn('Fee estimate refresh failed', err);
                        }
                    }

                    classSel?.addEventListener('change', () => { filter(); refreshEstimate(); });
                    sessionSel?.addEventListener('change', () => { filter(); refreshEstimate(); });
                    filter();
                })();
            </script>
        @endif

        @if ($step === 5)
            <h2 class="text-lg font-semibold">Upload documents</h2>
            <p class="text-sm text-slate-500">Birth certificate is required for office verification. Files are stored under <code class="text-xs">public/uploads/enquiries/{{ $enquiry->enquiry_no }}/</code></p>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-form.label :required="true">Birth certificate</x-form.label>
                    <input type="file" name="birth_certificate" class="erp-input" accept=".pdf,image/*" @required($enquiry->documents->where('doc_type', 'birth_certificate')->isEmpty())>
                </div>
                <div>
                    <x-form.label>Aadhaar</x-form.label>
                    <input type="file" name="aadhaar" class="erp-input" accept=".pdf,image/*">
                </div>
                <div>
                    <x-form.label>Photo</x-form.label>
                    <input type="file" name="applicant_photo" class="erp-input" accept="image/*">
                </div>
                <div>
                    <x-form.label>Transfer certificate</x-form.label>
                    <input type="file" name="transfer_certificate" class="erp-input" accept=".pdf,image/*">
                </div>
                <div>
                    <x-form.label>Other document</x-form.label>
                    <input type="file" name="other_document" class="erp-input" accept=".pdf,image/*">
                </div>
                <div>
                    <x-form.label>Other title</x-form.label>
                    <input name="other_title" class="erp-input" placeholder="e.g. Income certificate">
                </div>
            </div>
            @if ($enquiry->documents->isNotEmpty())
                <h3 class="text-sm font-semibold">Uploaded</h3>
                <ul class="space-y-1 text-sm">
                    @foreach ($enquiry->documents as $doc)
                        <li>
                            <a class="text-emerald-700 underline" href="{{ $doc->url() }}" target="_blank">{{ $doc->title ?: $doc->doc_type }}</a>
                            @if ($doc->is_verified)<span class="text-xs text-emerald-600">· verified</span>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif

        @if ($step === 6)
            <h2 class="text-lg font-semibold">Review &amp; submit application</h2>
            <dl class="grid gap-2 text-sm md:grid-cols-2">
                <div><dt class="text-slate-500">Applicant</dt><dd class="font-medium">{{ $enquiry->displayStudentName() }}</dd></div>
                <div><dt class="text-slate-500">DOB / gender</dt><dd>{{ optional($enquiry->date_of_birth)->format('d-m-Y') }} · {{ $enquiry->gender }}</dd></div>
                <div><dt class="text-slate-500">Session</dt><dd>{{ $enquiry->academicSession?->name }}</dd></div>
                <div><dt class="text-slate-500">Class / section</dt><dd>{{ $enquiry->schoolClass?->name }} {{ $enquiry->section?->name }}</dd></div>
                <div><dt class="text-slate-500">Guardian</dt><dd>{{ $enquiry->guardian_name }} · {{ $enquiry->guardian_mobile }}</dd></div>
                <div><dt class="text-slate-500">Emergency</dt><dd>{{ $enquiry->emergency_contact_name }} · {{ $enquiry->emergency_contact_mobile }}</dd></div>
                <div class="md:col-span-2"><dt class="text-slate-500">Address</dt><dd>{{ $enquiry->address }}, {{ $enquiry->village_city }} {{ $enquiry->district }} {{ $enquiry->state }} {{ $enquiry->pincode }}</dd></div>
                <div><dt class="text-slate-500">Documents</dt><dd>{{ $enquiry->documents->count() }} file(s)</dd></div>
            </dl>
            @if ($duplicates->isNotEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <strong>Possible duplicates detected</strong> (name / DOB / guardian mobile). Review before submitting.
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($duplicates as $dup)
                            <li>{{ $dup->student_name ?? $dup->admission_no ?? $dup->enquiry_no }}</li>
                        @endforeach
                    </ul>
                    <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="force_create" value="1"> Submit anyway</label>
                </div>
            @endif
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="confirm_submit" value="1" required>
                <span>I confirm all details are correct and ready for office review. <span class="font-bold text-rose-600">*</span></span>
            </label>
        @endif

        <div class="flex flex-wrap justify-between gap-2 border-t border-slate-100 pt-4">
            @if ($step > 2)
                <a href="{{ route('enquiries.application', ['enquiry' => $enquiry, 'step' => $step - 1]) }}" class="erp-btn-secondary">← Back</a>
            @else
                <span></span>
            @endif
            <button type="submit" class="erp-btn-primary">{{ $step === 6 ? 'Submit application' : 'Save & continue →' }}</button>
        </div>
    </form>
@endsection
