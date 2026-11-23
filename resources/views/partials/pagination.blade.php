@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="পেজ নেভিগেশন">
        @if ($paginator->onFirstPage())
            <span class="pagination__item is-disabled">← আগের</span>
        @else
            <a class="pagination__item" href="{{ $paginator->previousPageUrl() }}" rel="prev">← আগের</a>
        @endif

        @isset($elements)
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pagination__item is-disabled">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pagination__item is-current" aria-current="page">{{ bn_digits($page) }}</span>
                        @else
                            <a class="pagination__item" href="{{ $url }}">{{ bn_digits($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endisset

        @if ($paginator->hasMorePages())
            <a class="pagination__item" href="{{ $paginator->nextPageUrl() }}" rel="next">পরের →</a>
        @else
            <span class="pagination__item is-disabled">পরের →</span>
        @endif
    </nav>
@endif
