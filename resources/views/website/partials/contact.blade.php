<div class="wrap grid gap-10 py-12 lg:grid-cols-2">
    <div>
        <h2 class="section-title">{{ $site['contact_form_title'] }}</h2>
        @if (session('contact_success'))
            <p role="status" class="mt-5 rounded-xl border border-emerald-300 bg-emerald-50 p-4 font-semibold text-emerald-900">{{ session('contact_success') }}</p>
        @endif
        <form method="POST" action="{{ route('website.contact.store') }}" class="mt-6 space-y-4">
            @csrf
            <input type="text" name="company" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">
            @foreach (['name' => ['Your name', 'text', true, 'name'], 'phone' => ['Mobile number', 'tel', true, 'tel'], 'email' => ['Email (optional)', 'email', false, 'email'], 'subject' => ['Subject (optional)', 'text', false, 'off']] as $field => [$label, $type, $required, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-1 block text-sm font-bold">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" autocomplete="{{ $autocomplete }}" @required($required) class="field">
                    @error($field)<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div>
                <label for="message" class="mb-1 block text-sm font-bold">Message</label>
                <textarea id="message" name="message" rows="5" required maxlength="2000" class="field">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <p class="text-xs text-slate-500">{{ $site['contact_privacy_note'] }} See our <a href="{{ url('privacy-policy') }}" class="underline">Privacy Policy</a>.</p>
            <button type="submit" class="btn btn-green w-full sm:w-auto">Send message</button>
        </form>
    </div>
    <div>
        <h2 class="section-title">{{ $site['contact_visit_title'] }}</h2>
        <address class="mt-6 space-y-3 not-italic">
            <p><strong>Address:</strong> {{ $site['address'] }} {{ $site['postal_code'] }}</p>
            @if (filled($site['phone']))
                <p><strong>Phone:</strong> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="underline">{{ $site['phone'] }}</a></p>
            @endif
            @if (filled($site['email']))
                <p><strong>Email:</strong> <a href="mailto:{{ $site['email'] }}" class="underline">{{ $site['email'] }}</a></p>
            @endif
            <p><strong>Office hours:</strong> {{ $site['office_hours'] }}</p>
        </address>
        @if (filled($site['map_embed_url']))
            <iframe src="{{ $site['map_embed_url'] }}" title="Map showing the school" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="mt-6 h-72 w-full rounded-2xl border-0"></iframe>
        @endif
    </div>
</div>
