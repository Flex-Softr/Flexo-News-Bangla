<a class="logo" href="{{ route('home') }}" aria-label="{{ setting('site_name') }}">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ setting('site_name') }}" height="{{ (int) setting('header_logo_height') }}">
    @else
        <span class="logo__text">{{ setting('site_name') }}</span>
    @endif
</a>
