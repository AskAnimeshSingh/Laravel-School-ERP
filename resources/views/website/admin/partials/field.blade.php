@php
    $type ??= 'text';
    $value = old($name, $value ?? '');
@endphp
<div class="{{ $class ?? '' }}">
    <label for="f-{{ $name }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows ?? 3 }}" class="erp-input">{{ $value }}</textarea>
    @else
        <input id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" class="erp-input" @required($required ?? false)>
    @endif
    @isset($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endisset
</div>
