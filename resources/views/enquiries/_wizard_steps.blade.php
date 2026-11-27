@php
    $labels = [
        1 => 'Enquiry',
        2 => 'Applicant',
        3 => 'Parents',
        4 => 'Session/Class',
        5 => 'Documents',
        6 => 'Review',
    ];
@endphp
<nav class="mb-6" aria-label="Application steps">
    <ol class="flex flex-wrap gap-2 text-xs">
        @foreach ($labels as $n => $label)
            @php
                $active = $n === $step;
                $done = isset($enquiry) && (int) $enquiry->application_step > $n;
            @endphp
            <li class="flex items-center gap-1 rounded-full px-3 py-1.5 font-semibold
                {{ $active ? 'bg-emerald-600 text-white' : ($done ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600') }}">
                <span class="font-mono">{{ $n }}</span>
                <span class="hidden sm:inline">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
</nav>