@extends('layouts.app')

@section('title', __('Leave & corrections'))

@section('content')
    @include('portal._header', ['title' => 'Leave & corrections'])

    @if ($child)
        <div class="grid gap-4 lg:grid-cols-2">
            <section class="erp-card p-4">
                <h2 class="mb-2 font-semibold">{{ __('Apply for leave') }}</h2>
                <form method="POST" action="{{ route('portal.leave.store') }}" class="space-y-2 text-sm">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $child->id }}">
                    <label class="block">{{ __('From') }}<input type="date" name="starts_on" class="erp-input mt-1 w-full" min="{{ now('Asia/Kolkata')->toDateString() }}" required></label>
                    <label class="block">{{ __('To') }}<input type="date" name="ends_on" class="erp-input mt-1 w-full" min="{{ now('Asia/Kolkata')->toDateString() }}" required></label>
                    <label class="block">{{ __('Reason') }}<textarea name="reason" class="erp-input mt-1 w-full" rows="2" required></textarea></label>
                    <button class="erp-btn-primary erp-btn-sm">{{ __('Send') }}</button>
                </form>
                <ul class="mt-4 space-y-1 text-sm">
                    @foreach ($leaves as $leave)
                        <li>{{ $leave->starts_on->format('d-m-Y') }} → {{ $leave->ends_on->format('d-m-Y') }} <x-status-pill :status="$leave->status" /></li>
                    @endforeach
                </ul>
            </section>

            <section class="erp-card p-4">
                <h2 class="mb-2 font-semibold">{{ __('Ask to correct a detail') }}</h2>
                <form method="POST" action="{{ route('portal.corrections.store') }}" class="space-y-2 text-sm">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $child->id }}">
                    <label class="block">{{ __('Detail') }}
                        <select name="field_key" class="erp-input mt-1 w-full">
                            @foreach ($fields as $key => $label)
                                <option value="{{ $key }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">{{ __('Correct value') }}<input name="new_value" class="erp-input mt-1 w-full" required placeholder="{{ __('For a date use YYYY-MM-DD') }}"></label>
                    <label class="block">{{ __('Reason') }}<textarea name="reason" class="erp-input mt-1 w-full" rows="2" required></textarea></label>
                    <button class="erp-btn-primary erp-btn-sm">{{ __('Send') }}</button>
                </form>
                <ul class="mt-4 space-y-1 text-sm">
                    @foreach ($corrections as $correction)
                        <li>{{ __($fields[$correction->field_key] ?? $correction->field_key) }}: {{ $correction->new_value }} <x-status-pill :status="$correction->status" /></li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif
@endsection
