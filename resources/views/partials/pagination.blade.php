@if ($paginator->hasPages())
    <div class="pager">
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}, {{ $paginator->total() }} in total</span>
        <span class="links">
            @if ($paginator->onFirstPage())
                <span class="btn btn-quiet btn-sm" aria-disabled="true">Previous</span>
            @else
                <a class="btn btn-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn btn-secondary btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="btn btn-quiet btn-sm" aria-disabled="true">Next</span>
            @endif
        </span>
    </div>
@endif
