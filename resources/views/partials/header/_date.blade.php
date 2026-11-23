@if (setting('header_show_date') || setting('header_show_tagline'))
    <div class="masthead__date">
        @if (setting('header_show_date'))<strong>{{ bn_fulldate(now()) }}</strong>@endif
        @if (setting('header_show_tagline'))<span>{{ setting('site_tagline') }}</span>@endif
    </div>
@endif
