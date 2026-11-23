<div class="hdr__topbar">
    <div class="container hdr__topbar-in">
        @include('partials.header._date')
        @include('partials.header._social')
    </div>
</div>
<div class="hdr__top">
    <div class="container masthead">
        @include('partials.header._logo')
        <div class="masthead__ad">@if (setting('header_show_ad'))@include('partials.ad', ['slot' => 'header_banner'])@endif</div>
    </div>
</div>
@include('partials.header._navbar')
