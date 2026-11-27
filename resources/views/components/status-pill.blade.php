@props(['status'])

@php
    $key = strtolower(str_replace(' ', '_', (string) $status));
@endphp

<span {{ $attributes->class(['status-pill', 'status-'.$key]) }}>
    {{ str_replace('_', ' ', (string) $status) }}
</span>
