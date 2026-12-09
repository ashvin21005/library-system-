@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="pagination-links" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="pagination-control" aria-disabled="true">Previous</span>
        @else
            <a class="pagination-control" href="{{ $paginator->previousPageUrl() }}">Previous</a>
        @endif
        <span class="pagination-status" aria-current="page">
            Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
        </span>
        @if ($paginator->hasMorePages())
            <a class="pagination-control" href="{{ $paginator->nextPageUrl() }}">Next</a>
        @else
            <span class="pagination-control" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
