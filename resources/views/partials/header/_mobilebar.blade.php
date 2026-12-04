{{-- Phone header (shown only on small screens, for every header design):
     [menu]  LOGO  [search]  / date under the logo. The category strip (navbar) sits below and swipes sideways. --}}
<div class="mbar hdr__top">
    <div class="container mbar__row">
        <button type="button" class="icon-btn" data-drawer-open aria-label="মেনু খুলুন" aria-controls="drawer">@svg('fas-bars', 'i i--lg')</button>
        @include('partials.header._logo')
        @if (setting('header_show_search'))
            <button type="button" class="icon-btn" data-search-toggle aria-label="অনুসন্ধান">@svg('fas-magnifying-glass', 'i i--lg')</button>
        @else
            <span></span>
        @endif
    </div>
    @if (setting('header_show_date'))
        <div class="mbar__date">{{ bn_fulldate_both(now()) }}</div>
    @endif
</div>
