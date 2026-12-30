<a class="logo" href="{{ route('home') }}" aria-label="{{ site_brand() }}">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ site_brand() }}" height="{{ (int) setting('header_logo_height') }}">
    @else
        <span class="logo__text">{{ setting('site_name') }}</span>
    @endif
</a>
