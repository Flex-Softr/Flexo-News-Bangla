@php($mode = request()->routeIs('admin.*') ? 'numbers' : setting('pagination_mode', 'load_more'))

@if ($paginator->hasPages())
    @if ($mode !== 'numbers')
        {{-- Progressive enhancement: public/js/site.js turns this link into "load more" / infinite scroll.
             Without JavaScript it is simply a link to the next page. --}}
        @if ($paginator->hasMorePages())
            <div class="more" data-more data-next="{{ $paginator->nextPageUrl() }}" data-mode="{{ $mode }}">
                <a class="more__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">
                    <span class="more__label">আরও দেখুন</span>
                    <span class="more__spin" aria-hidden="true"></span>
                </a>
            </div>
        @endif
    @else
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
@endif
