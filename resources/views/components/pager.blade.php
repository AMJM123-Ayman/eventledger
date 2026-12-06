@props(['items'])
@if ($items->hasPages())
    <div class="pager">
        <span>{{ $items->firstItem() }}&ndash;{{ $items->lastItem() }} of {{ $items->total() }}</span>
        <div class="links">
            @if ($items->onFirstPage())
                <span class="btn btn-sm" aria-disabled="true">Previous</span>
            @else
                <a class="btn btn-sm" href="{{ $items->previousPageUrl() }}">Previous</a>
            @endif
            @if ($items->hasMorePages())
                <a class="btn btn-sm" href="{{ $items->nextPageUrl() }}">Next</a>
            @else
                <span class="btn btn-sm" aria-disabled="true">Next</span>
            @endif
        </div>
    </div>
@endif
