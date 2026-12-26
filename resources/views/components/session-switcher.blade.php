@props(['sessions', 'current' => null])

{{-- Each option is a submit button, so switching works without JavaScript. --}}
<form method="POST" action="{{ route('session.switch') }}" {{ $attributes }}>
    @csrf
    <details class="erp-dropdown" data-dropdown>
        <summary class="erp-dropdown-toggle" aria-label="Academic session {{ $current?->name }}">
            <span>{{ $current?->name ?? 'Select' }}</span>
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="erp-dropdown-arrow h-4 w-4 shrink-0"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <ul class="erp-dropdown-menu">
            @foreach ($sessions as $session)
                @php $selected = optional($current)->id === $session->id; @endphp
                <li>
                    <button type="submit" name="academic_session_id" value="{{ $session->id }}" class="erp-dropdown-option {{ $selected ? 'is-selected' : '' }}" @if ($selected) aria-current="true" @endif>
                        <span>{{ $session->name }}{{ $session->is_current ? ' · current' : '' }}</span>
                        @if ($selected)
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0"><path d="m5 12 5 5L20 7"/></svg>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </details>
</form>
