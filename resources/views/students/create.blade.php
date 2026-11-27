@extends('layouts.app')

@section('title', 'Direct admission')

@section('content')
    <h1 class="font-[family-name:var(--font-display)] text-3xl text-slate-900">Direct admission</h1>
    <p class="mb-2 text-sm text-slate-500">Full student profile — confirmed seat without enquiry workflow. Creates permanent admission number.</p>
    <p class="mb-6 text-xs text-slate-500"><span class="font-bold text-rose-600">*</span> marks mandatory fields.</p>

    <form method="POST" action="{{ route('students.store') }}" enctype="multipart/form-data" class="erp-card max-w-5xl space-y-6 p-5">
        @csrf

        <section class="grid gap-4 md:grid-cols-3">
            <h2 class="md:col-span-3 text-lg font-semibold">Student identity</h2>
            <div>
                <x-form.label :required="true">First name</x-form.label>
                <input name="first_name" class="erp-input" value="{{ old('first_name') }}">
            </div>
            <div>
                <x-form.label>Middle name</x-form.label>
                <input name="middle_name" class="erp-input" value="{{ old('middle_name') }}">
            </div>
            <div>
                <x-form.label>Last name</x-form.label>
                <input name="last_name" class="erp-input" value="{{ old('last_name') }}">
            </div>
            <div class="md:col-span-3">
                <x-form.label>Or full name</x-form.label>
                <input name="student_name" class="erp-input" value="{{ old('student_name') }}">
            </div>
            <div>
                <x-form.label :required="true">Date of birth</x-form.label>
                <input type="text" name="date_of_birth" class="erp-input js-datepicker" value="{{ old('date_of_birth') }}" required autocomplete="off">
            </div>
            <div>
                <x-form.label :required="true">Gender</x-form.label>
                <select name="gender" class="erp-input" required>
                    <option value="">Select</option>
                    @foreach (['male','female','other'] as $g)
                        <option value="{{ $g }}" @selected(old('gender') === $g)>{{ ucfirst($g) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-form.label>Blood group</x-form.label>
                <input name="blood_group" class="erp-input" value="{{ old('blood_group') }}">
            </div>
            <div>
                <x-form.label>Religion</x-form.label>
                <input name="religion" class="erp-input" value="{{ old('religion') }}">
            </div>
            <div>
                <x-form.label>Category</x-form.label>
                <input name="category" class="erp-input" value="{{ old('category') }}">
            </div>
            <div>
                <x-form.label>Aadhaar (last 4)</x-form.label>
                <input name="aadhaar_last4" maxlength="4" class="erp-input" value="{{ old('aadhaar_last4') }}">
            </div>
            <div class="md:col-span-2">
                <x-form.label>Student photograph</x-form.label>
                <input type="file" name="photo" class="erp-input" accept="image/*">
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2">
            <h2 class="md:col-span-2 text-lg font-semibold">Academic placement</h2>
            <div>
                <x-form.label :required="true">Academic session</x-form.label>
                <select name="academic_session_id" id="direct-session" class="erp-input" required>
                    @foreach ($sessions as $session)
                        <option value="{{ $session->id }}" @selected(old('academic_session_id', optional($currentAcademicSession)->id) == $session->id)>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-form.label :required="true">Class</x-form.label>
                <select name="school_class_id" id="direct-class" class="erp-input" required>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('school_class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-form.label>Section</x-form.label>
                <select name="section_id" class="erp-input">
                    <option value="">—</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected(old('section_id') == $section->id)>{{ $section->schoolClass?->name }}-{{ $section->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-form.label>Admission date</x-form.label>
                <input type="text" name="admission_date" class="erp-input js-datepicker" value="{{ old('admission_date') }}" autocomplete="off">
            </div>
            <div class="md:col-span-2">
                <x-form.label>Previous school</x-form.label>
                <input name="previous_school" class="erp-input" value="{{ old('previous_school') }}">
            </div>
            <div class="md:col-span-2" id="direct-fee-estimate">
                <x-fee-estimate-card :estimate="$estimate" :selectable-optional="true" :selected-optional="old('optional_fee_head_ids', [])" />
            </div>
        </section>
        <script>
            (function () {
                const classSel = document.getElementById('direct-class');
                const sessionSel = document.getElementById('direct-session');
                const box = document.getElementById('direct-fee-estimate');
                const base = (document.querySelector('meta[name="app-base"]')?.content || '').replace(/\/$/, '');
                async function refresh() {
                    if (!classSel?.value || !sessionSel?.value || !box) return;
                    window.location = `{{ route('students.create') }}?school_class_id=${classSel.value}&academic_session_id=${sessionSel.value}`;
                }
                // Keep form state: soft reload estimate via JSON into box would be nicer; use GET for reliability.
                classSel?.addEventListener('change', () => {
                    const url = `${base}/fees/estimate/json?school_class_id=${encodeURIComponent(classSel.value)}&academic_session_id=${encodeURIComponent(sessionSel.value)}`;
                    fetch(url, { headers: { Accept: 'application/json' } })
                        .then((r) => r.json())
                        .then((json) => {
                            const e = json.estimate || {};
                            if (!e.available) {
                                box.innerHTML = `<div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">${e.message || 'No published plan.'}</div>`;
                                return;
                            }
                            const fixed = (e.fixed_lines || []).map((l) => `<li class="flex justify-between gap-2 border-b border-slate-100 py-1"><span>${l.name}</span><span class="font-medium">₹${Number(l.amount).toFixed(2)}</span></li>`).join('');
                            const optional = (e.optional_lines || []).map((l) => `<li class="flex items-start justify-between gap-2 border-b border-slate-100 py-1"><label class="flex flex-1 items-start gap-2"><input type="checkbox" name="optional_fee_head_ids[]" value="${l.head_id}" class="mt-1"><span>${l.name}</span></label><span class="font-medium">₹${Number(l.amount).toFixed(2)}</span></li>`).join('') || '<li class="text-slate-500">No optional add-ons.</li>';
                            box.innerHTML = `<div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm"><div class="flex justify-between"><div><h3 class="font-semibold">Year fee estimate</h3><p class="text-xs text-slate-500">${e.class_name || ''} · ${e.plan_name || ''}</p></div><div class="text-right"><div class="text-xs text-slate-500">Fixed year total</div><div class="text-xl font-bold text-emerald-800">₹${Number(e.fixed_year_total || 0).toFixed(2)}</div></div></div><div class="mt-4 grid gap-4 md:grid-cols-2"><div><h4 class="text-xs font-bold uppercase text-slate-500">Fixed</h4><ul class="mt-2 text-sm">${fixed}</ul></div><div><h4 class="text-xs font-bold uppercase text-slate-500">Optional</h4><ul class="mt-2 text-sm">${optional}</ul></div></div></div>`;
                        })
                        .catch(() => {});
                });
                sessionSel?.addEventListener('change', () => classSel?.dispatchEvent(new Event('change')));
            })();
        </script>

        <section class="grid gap-4 md:grid-cols-2">
            <h2 class="md:col-span-2 text-lg font-semibold">Address</h2>
            <div class="md:col-span-2">
                <x-form.label :required="true">Address line</x-form.label>
                <textarea name="address" class="erp-input" rows="2" required>{{ old('address') }}</textarea>
            </div>
            <div>
                <x-form.label>Village / city</x-form.label>
                <input name="village_city" class="erp-input" value="{{ old('village_city') }}">
            </div>
            <div>
                <x-form.label>District</x-form.label>
                <input name="district" class="erp-input" value="{{ old('district') }}">
            </div>
            <div>
                <x-form.label>State</x-form.label>
                <input name="state" class="erp-input" value="{{ old('state') }}">
            </div>
            <div>
                <x-form.label>PIN code</x-form.label>
                <input name="pincode" class="erp-input" value="{{ old('pincode') }}" inputmode="numeric">
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2">
            <h2 class="md:col-span-2 text-lg font-semibold">Parents &amp; guardians</h2>
            <div>
                <x-form.label>Father name</x-form.label>
                <input name="father_name" class="erp-input" value="{{ old('father_name') }}">
            </div>
            <div>
                <x-form.label>Father mobile</x-form.label>
                <input name="father_mobile" class="erp-input" value="{{ old('father_mobile') }}" inputmode="tel">
            </div>
            <div>
                <x-form.label>Mother name</x-form.label>
                <input name="mother_name" class="erp-input" value="{{ old('mother_name') }}">
            </div>
            <div>
                <x-form.label>Mother mobile</x-form.label>
                <input name="mother_mobile" class="erp-input" value="{{ old('mother_mobile') }}" inputmode="tel">
            </div>
            <div>
                <x-form.label :required="true">Primary guardian name</x-form.label>
                <input name="guardian_name" class="erp-input" value="{{ old('guardian_name') }}" required>
            </div>
            <div>
                <x-form.label :required="true">Primary guardian mobile</x-form.label>
                <input name="guardian_mobile" class="erp-input" value="{{ old('guardian_mobile') }}" required inputmode="tel">
            </div>
            <div>
                <x-form.label>Guardian email</x-form.label>
                <input type="email" name="guardian_email" class="erp-input" value="{{ old('guardian_email') }}">
            </div>
            <div>
                <x-form.label :required="true">Relation</x-form.label>
                <select name="guardian_relation" class="erp-input" required>
                    @foreach (['father','mother','guardian','uncle','aunt','grandparent'] as $rel)
                        <option value="{{ $rel }}" @selected(old('guardian_relation', 'father') === $rel)>{{ ucfirst($rel) }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-3">
            <h2 class="md:col-span-3 text-lg font-semibold">Emergency contact</h2>
            <div>
                <x-form.label :required="true">Name</x-form.label>
                <input name="emergency_contact_name" class="erp-input" value="{{ old('emergency_contact_name') }}" required>
            </div>
            <div>
                <x-form.label :required="true">Mobile</x-form.label>
                <input name="emergency_contact_mobile" class="erp-input" value="{{ old('emergency_contact_mobile') }}" required inputmode="tel">
            </div>
            <div>
                <x-form.label :required="true">Relation</x-form.label>
                <input name="emergency_contact_relation" class="erp-input" value="{{ old('emergency_contact_relation') }}" required>
            </div>
        </section>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="create_parent_login" value="1" @checked(old('create_parent_login', true))>
            Create parent login (default password: password)
        </label>

        <div class="flex gap-2 border-t border-slate-100 pt-4">
            <button class="erp-btn-primary">Admit student</button>
            <a href="{{ route('students.index') }}" class="erp-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
