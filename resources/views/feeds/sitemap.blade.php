{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ url('/') }}</loc><changefreq>always</changefreq><priority>1.0</priority></url>
@foreach ($categories as $category)
    <url><loc>{{ $category->url }}</loc><lastmod>{{ $category->updated_at?->toIso8601String() }}</lastmod><changefreq>hourly</changefreq><priority>0.7</priority></url>
@endforeach
@foreach ($articles as $article)
    <url><loc>{{ $article->url }}</loc><lastmod>{{ $article->updated_at?->toIso8601String() }}</lastmod><priority>0.6</priority></url>
@endforeach
</urlset>
