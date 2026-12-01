{{-- Public header. The design is chosen in Admin -> থিম ও হেডার (setting header_style).
     classic / dark / brand share one markup (only CSS differs); centered, compact and magazine have their own. --}}
@php
    $style = setting('header_style');
    $dark = $style === 'dark';
    $logoUrl = ($dark && setting('logo_dark') ? upload_url(setting('logo_dark')) : null) ?: upload_url(setting('logo'));
    $template = in_array($style, ['centered', 'compact', 'magazine'], true) ? $style : 'classic';
    $navCenter = setting('nav_align') === 'center' || $style === 'centered';
@endphp
<header class="site-header hdr hdr--{{ $style }}{{ setting('header_sticky') ? ' hdr--sticky' : '' }}">
    @include('partials.header._mobilebar')
    @include('partials.header.'.$template)
</header>
