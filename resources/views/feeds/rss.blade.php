{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('portal.name') }}</title>
        <link>{{ url('/') }}</link>
        <description>{{ config('portal.description') }}</description>
        <language>bn</language>
        <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
@foreach ($articles as $article)
        <item>
            <title>{{ $article->title }}</title>
            <link>{{ $article->url }}</link>
            <guid isPermaLink="true">{{ $article->url }}</guid>
            <pubDate>{{ $article->published_at->toRfc2822String() }}</pubDate>
            <category>{{ $article->category?->name }}</category>
            <description>{{ $article->summary }}</description>
        </item>
@endforeach
    </channel>
</rss>
