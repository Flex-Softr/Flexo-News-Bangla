{{-- Expects $seo (built by App\Support\Seo). All output is escaped by {{ }}. --}}
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@if ($seo['noindex'])
    <meta name="robots" content="noindex, nofollow">
@else
    <meta name="robots" content="index, follow, max-image-preview:large">
@endif

<meta property="og:site_name" content="{{ setting('site_name') }}">
<meta property="og:locale" content="bn_BD">
<meta property="og:type" content="{{ $seo['type'] }}">
<meta property="og:title" content="{{ $seo['headline'] ?? $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:image" content="{{ $seo['image'] }}">
@isset($seo['image_w'])
    <meta property="og:image:width" content="{{ $seo['image_w'] }}">
    <meta property="og:image:height" content="{{ $seo['image_h'] }}">
@endisset
<meta name="twitter:card" content="summary_large_image">

@if (($seo['type'] ?? '') === 'article')
    <meta property="article:published_time" content="{{ $seo['published'] }}">
    <meta property="article:modified_time" content="{{ $seo['modified'] }}">
    <meta property="article:section" content="{{ $seo['section'] }}">
    @php
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $seo['headline'],
            'description' => $seo['description'],
            'image' => [$seo['image']],
            'datePublished' => $seo['published'],
            'dateModified' => $seo['modified'],
            'inLanguage' => 'bn',
            'mainEntityOfPage' => $seo['canonical'],
            'author' => [['@type' => 'Person', 'name' => $seo['author'] ?? setting('site_name')]],
            'publisher' => array_filter(['@type' => 'Organization', 'name' => setting('site_name'), 'url' => url('/'),
                'logo' => setting('logo') ? ['@type' => 'ImageObject', 'url' => upload_url(setting('logo'))] : null]),
        ];
    @endphp
    {{-- JSON_HEX_TAG makes "</script>" inside a headline harmless --}}
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
