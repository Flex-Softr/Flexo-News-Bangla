@php
    $headerSocials = array_filter([
        'fab-facebook-f' => ['Facebook', setting('social_facebook')],
        'fab-youtube' => ['YouTube', setting('social_youtube')],
        'fab-x-twitter' => ['X', setting('social_x')],
        'fab-linkedin-in' => ['LinkedIn', setting('social_linkedin')],
    ], fn ($s) => filled($s[1]) && str_starts_with($s[1], 'http'));
@endphp
@if (setting('header_show_social') && $headerSocials)
    <p class="hdr__social">
        @foreach ($headerSocials as $icon => [$name, $url])
            <a href="{{ $url }}" target="_blank" rel="noopener nofollow" aria-label="{{ $name }}">@svg($icon, 'i')</a>
        @endforeach
    </p>
@endif
