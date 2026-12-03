{{-- simple Previous / Next pager for admin tables --}}
@if ($items->hasPages())
    <nav class="pager" aria-label="Pages">
        @if ($items->onFirstPage())
            <span class="btn btn-soft btn-sm" aria-disabled="true">Previous</span>
        @else
            <a class="btn btn-soft btn-sm" href="{{ $items->previousPageUrl() }}">Previous</a>
        @endif
        <span class="muted">Page {{ $items->currentPage() }} of {{ $items->lastPage() }} · {{ number_format($items->total()) }} total</span>
        @if ($items->hasMorePages())
            <a class="btn btn-soft btn-sm" href="{{ $items->nextPageUrl() }}">Next</a>
        @else
            <span class="btn btn-soft btn-sm" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
