@if ($paginator->hasPages())
    @php
        $linkClasses = 'grid min-h-11 min-w-11 place-items-center rounded-md px-3 text-muted transition-colors hover:bg-raised hover:text-ink aria-[current=page]:bg-raised aria-[current=page]:text-ink';
    @endphp

    <nav aria-label="{{ __('Pagination Navigation') }}" class="mt-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
        <p class="text-[15px] text-muted tabular-nums">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} {{ __('of') }} {{ $paginator->total() }}
        </p>

        <div class="-mx-3 flex flex-wrap items-center gap-0.5 tabular-nums">
            @unless ($paginator->onFirstPage())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $linkClasses }}">{!! __('pagination.previous') !!}</a>
            @endunless

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden px-2 text-muted sm:inline">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                            @if ($page === $paginator->currentPage()) aria-current="page" @endif
                            class="{{ $linkClasses }} max-sm:hidden">{{ $page }}</a>
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $linkClasses }}">{!! __('pagination.next') !!}</a>
            @endif
        </div>
    </nav>
@endif
