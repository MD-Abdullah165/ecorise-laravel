@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="button button-outline button-small" aria-disabled="true">Previous</span>
        @else
            <a class="button button-outline button-small" rel="prev" href="{{ $paginator->previousPageUrl() }}">Previous</a>
        @endif

        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="button button-outline button-small" rel="next" href="{{ $paginator->nextPageUrl() }}">Next</a>
        @else
            <span class="button button-outline button-small" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
