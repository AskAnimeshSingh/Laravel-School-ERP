<x-page-hero :title="__($title)" :subtitle="$child ? $child->fullName().' · '.($child->schoolClass?->name ?? '').' '.($child->section?->name ?? '') : null" />

@if ($children->count() > 1)
    <nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ __('Choose child') }}">
        @foreach ($children as $option)
            <a href="{{ request()->url() }}?child={{ $option->id }}" class="{{ $option->id === $child?->id ? 'erp-btn-primary' : 'erp-btn-secondary' }} erp-btn-sm">{{ $option->first_name }}</a>
        @endforeach
    </nav>
@endif

@unless ($child)
    <p class="erp-card p-5 text-sm">{{ __('No child is linked to this account yet. Please contact the school office.') }}</p>
@endunless
