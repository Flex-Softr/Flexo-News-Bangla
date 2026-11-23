<div class="hdr__top">
    <div class="container masthead masthead--center">
        <div class="masthead__side">@include('partials.header._date')</div>
        @include('partials.header._logo')
        <div class="masthead__side masthead__side--end">@include('partials.header._social')</div>
    </div>
    @if (setting('header_show_ad'))
        <div class="container masthead__adrow">@include('partials.ad', ['slot' => 'header_banner'])</div>
    @endif
</div>
@include('partials.header._navbar')
