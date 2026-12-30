@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pages">
        <div>
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-small" aria-disabled="true">Previous</span>
            @else
                <a class="btn btn-secondary btn-small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif
        </div>
        <span class="pagination-info">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        <div>
            @if ($paginator->hasMorePages())
                <a class="btn btn-secondary btn-small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="btn btn-secondary btn-small" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
