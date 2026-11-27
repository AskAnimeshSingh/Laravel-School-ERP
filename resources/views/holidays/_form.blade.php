@php($holiday = $holiday ?? null)

<form method="POST" action="{{ $action }}" class="erp-card max-w-xl space-y-4 p-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <div>
        <label class="erp-label">Title (English)</label>
        <input type="text" name="title" class="erp-input" required value="{{ old('title', $holiday?->title) }}">
    </div>
    <div>
        <label class="erp-label">Title (Hindi)</label>
        <input type="text" name="title_hi" class="erp-input" value="{{ old('title_hi', $holiday?->title_hi) }}">
    </div>
    <div>
        <label class="erp-label">Date</label>
        <input type="date" name="holiday_date" class="erp-input js-datepicker" required value="{{ old('holiday_date', optional($holiday?->holiday_date)->format('Y-m-d')) }}">
    </div>
    <div>
        <label class="erp-label">Ends on (optional)</label>
        <input type="date" name="ends_on" class="erp-input js-datepicker" value="{{ old('ends_on', optional($holiday?->ends_on)->format('Y-m-d')) }}">
    </div>
    <div>
        <label class="erp-label">Notes</label>
        <textarea name="notes" class="erp-input" rows="3">{{ old('notes', $holiday?->notes) }}</textarea>
    </div>
    <div class="flex gap-2">
        <button class="erp-btn-primary">Save</button>
        <a href="{{ route('holidays.index') }}" class="erp-btn-secondary">Cancel</a>
    </div>
</form>

@if ($holiday && request()->user()->hasPermission('holidays.manage'))
    <form method="POST" action="{{ route('holidays.destroy', $holiday) }}" class="mt-4" onsubmit="return confirm('Remove this holiday?');">
        @csrf
        @method('DELETE')
        <button class="erp-btn-danger erp-btn-sm">Remove holiday</button>
    </form>
@endif