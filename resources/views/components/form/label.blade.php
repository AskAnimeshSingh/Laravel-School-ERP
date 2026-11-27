@props([
    'required' => false,
    'for' => null,
])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'mb-1 block text-sm font-medium text-slate-700']) }}>
    {{ $slot }}@if ($required)<span class="ml-0.5 font-bold text-rose-600" title="Required" aria-hidden="true">*</span><span class="sr-only"> (required)</span>@endif
</label>
