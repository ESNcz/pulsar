{{--
    Page numbers for a LengthAwarePaginator: $paginator->links('components.site.pagination').
    Laravel passes $paginator and $elements (page numbers, with "…" gaps as strings).
--}}
@if ($paginator->hasPages())
    <nav aria-label="Pages" class="flex flex-wrap items-center justify-center gap-2">
        @php($base = 'grid h-11 min-w-11 place-items-center rounded-sm px-3 text-base font-bold')

        @if ($paginator->onFirstPage())
            <span class="{{ $base }} text-muted opacity-50" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $base }} text-primary hover:bg-surface-muted">Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $base }} text-muted" aria-hidden="true">…</span>
            @else
                @foreach ($element as $number => $url)
                    @if ($number === $paginator->currentPage())
                        <span class="{{ $base }} bg-primary text-white" aria-current="page">{{ $number }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $base }} text-black hover:bg-surface-muted" aria-label="Page {{ $number }}">{{ $number }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $base }} text-primary hover:bg-surface-muted">Next</a>
        @else
            <span class="{{ $base }} text-muted opacity-50" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
