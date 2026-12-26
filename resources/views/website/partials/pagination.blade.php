@if ($paginator->hasPages())
    <nav aria-label="Pages" class="flex items-center justify-center gap-3">
        @unless ($paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-green">← Newer</a>
        @endunless
        <span class="text-sm text-slate-500">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-green">Older →</a>
        @endif
    </nav>
@endif
