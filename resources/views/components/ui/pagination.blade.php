@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-center gap-1 text-sm">
        @if ($paginator->onFirstPage())
            <span class="inline-flex h-tap items-center px-3 text-ink-muted/60" aria-disabled="true">&larr; Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-tap items-center rounded-full px-3 text-forest-800 hover:bg-cream-200">&larr; Previous</a>
        @endif

        <span class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex h-tap w-tap items-center justify-center text-ink-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex h-tap w-tap items-center justify-center rounded-full bg-forest-700 font-medium text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex h-tap w-tap items-center justify-center rounded-full text-forest-800 hover:bg-cream-200" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </span>

        <span class="px-2 text-ink-muted sm:hidden">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-tap items-center rounded-full px-3 text-forest-800 hover:bg-cream-200">Next &rarr;</a>
        @else
            <span class="inline-flex h-tap items-center px-3 text-ink-muted/60" aria-disabled="true">Next &rarr;</span>
        @endif
    </nav>
@endif
