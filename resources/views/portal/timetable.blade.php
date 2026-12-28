@extends('layouts.app')

@section('title', __('Timetable'))

@section('content')
    @include('portal._header', ['title' => 'Timetable'])

    @if ($child)
        @php $days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday']; @endphp
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($slots->groupBy('day_of_week') as $day => $periods)
                <section class="erp-card p-4 text-sm">
                    <h2 class="mb-2 font-semibold">{{ __($days[$day] ?? (string) $day) }}</h2>
                    @foreach ($periods as $slot)
                        <p class="border-t border-slate-100 py-1">{{ $slot->period_number }}. {{ $slot->subject?->name ?? '—' }} <span class="text-slate-500">{{ $slot->teacher?->name }}</span></p>
                    @endforeach
                </section>
            @empty
                <p class="erp-card p-5 text-sm text-slate-500">{{ __('Nothing to show yet.') }}</p>
            @endforelse
        </div>
    @endif
@endsection
