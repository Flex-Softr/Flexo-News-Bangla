@php
    $mode = request()->routeIs('admin.*') ? 'numbers' : setting('pagination_mode', 'load_more');
@endphp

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

            {{-- Compact window: first 2, current ±1, last 2, "…" for the gaps. 100 pages never means 100 buttons. --}}
            @php
                $last = $paginator->lastPage();
                $cur = $paginator->currentPage();
                $show = collect([1, 2, $last - 1, $last, $cur - 1, $cur, $cur + 1])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
                if ($cur <= 3) { $show = $show->merge(range(1, min(4, $last)))->unique()->sort()->values(); }
                if ($cur >= $last - 2) { $show = $show->merge(range(max(1, $last - 3), $last))->unique()->sort()->values(); }
            @endphp
            @foreach ($show as $i => $page)
                @if ($i > 0 && $page - $show[$i - 1] > 1)
                    <span class="pagination__item is-disabled">…</span>
                @endif
                @if ($page == $cur)
                    <span class="pagination__item is-current" aria-current="page">{{ bn_digits($page) }}</span>
                @else
                    <a class="pagination__item" href="{{ $paginator->url($page) }}">{{ bn_digits($page) }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="pagination__item" href="{{ $paginator->nextPageUrl() }}" rel="next">পরের →</a>
            @else
                <span class="pagination__item is-disabled">পরের →</span>
            @endif
        </nav>
    @endif
@endif
