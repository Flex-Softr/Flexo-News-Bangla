<div class="hdr__top">
    <div class="container masthead">
        @include('partials.header._logo')
        <div class="masthead__ad">@if (setting('header_show_ad'))@include('partials.ad', ['slot' => 'header_banner'])@endif</div>
        @include('partials.header._date')
    </div>
</div>
@include('partials.header._navbar')
