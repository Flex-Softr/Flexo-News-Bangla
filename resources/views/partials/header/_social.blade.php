@php($headerSocials = social_links())
@if (setting('header_show_social') && $headerSocials)
    <p class="hdr__social">
        @foreach ($headerSocials as $icon => [$name, $url])
            <a href="{{ $url }}" target="_blank" rel="noopener nofollow" aria-label="{{ $name }}">@svg($icon, 'i')</a>
        @endforeach
    </p>
@endif
