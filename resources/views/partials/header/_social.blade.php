@php
    $headerSocials = array_filter([
        'f' => ['Facebook', setting('social_facebook')],
        '▶' => ['YouTube', setting('social_youtube')],
        '𝕏' => ['X', setting('social_x')],
        'in' => ['LinkedIn', setting('social_linkedin')],
    ], fn ($s) => filled($s[1]) && str_starts_with($s[1], 'http'));
@endphp
@if (setting('header_show_social') && $headerSocials)
    <p class="hdr__social">
        @foreach ($headerSocials as $icon => [$name, $url])
            <a href="{{ $url }}" target="_blank" rel="noopener nofollow" aria-label="{{ $name }}">{{ $icon }}</a>
        @endforeach
    </p>
@endif
