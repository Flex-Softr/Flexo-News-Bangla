@extends('layouts.site')

@section('content')
    @if ($preview ?? false)
        <div class="preview-banner">প্রিভিউ মোড — এই সংবাদটি এখনও সবার জন্য প্রকাশিত নয়।
            <a href="{{ route('admin.articles.edit', $article) }}">সম্পাদনায় ফিরুন</a>
        </div>
    @endif

    <div class="layout">
        <article class="layout__main story"
                 @unless ($preview ?? false) data-hit-url="{{ route('article.hit', $article) }}" @endunless>
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">প্রচ্ছদ</a> ›
                <a href="{{ route('category.show', ['category' => $article->category->slug]) }}">{{ $article->category->name }}</a>
            </nav>

            @include('partials.ad', ['slot' => 'article_top'])

            <h1 class="story__title">{{ $article->title }}</h1>

            <p class="story__meta">
                <span>{{ $article->author->name }}</span>
                <time datetime="{{ $article->published_at?->toIso8601String() }}">
                    প্রকাশ: {{ bn_datetime($article->published_at) }}
                </time>
                @if ($article->updated_at && $article->published_at && $article->updated_at->gt($article->published_at->copy()->addMinutes(10)))
                    <time datetime="{{ $article->updated_at->toIso8601String() }}">হালনাগাদ: {{ bn_datetime($article->updated_at) }}</time>
                @endif
            </p>

            @if ($article->image_path)
                <figure class="story__figure">
                    <img class="fade" src="{{ $article->image_url }}" alt="{{ $article->image_caption ?: $article->title }}"
                         fetchpriority="high" decoding="async">
                    @if ($article->image_caption)
                        <figcaption>{{ $article->image_caption }}</figcaption>
                    @endif
                </figure>
            @endif

            {{-- Body is sanitised on save by App\Support\HtmlSanitizer, so raw output is intentional. --}}
            <div class="story__body">{!! $article->body !!}</div>

            @include('partials.ad', ['slot' => 'article_bottom'])

            @if ($article->tags->isNotEmpty())
                <p class="story__tags">
                    @foreach ($article->tags as $tag)
                        <a href="{{ route('tag.show', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                    @endforeach
                </p>
            @endif

            <p class="share">
                শেয়ার:
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($article->url) }}" rel="noopener nofollow" target="_blank">ফেসবুক</a>
                <a href="https://wa.me/?text={{ urlencode($article->title.' '.$article->url) }}" rel="noopener nofollow" target="_blank">হোয়াটসঅ্যাপ</a>
                <a href="https://twitter.com/intent/tweet?url={{ urlencode($article->url) }}&text={{ urlencode($article->title) }}" rel="noopener nofollow" target="_blank">এক্স</a>
            </p>

            @if ($related->isNotEmpty())
                <section class="block">
                    <x-section-title title="আরও পড়ুন" />
                    <div class="grid grid--4">
                        @foreach ($related as $item)
                            <x-article-card :article="$item" size="md" />
                        @endforeach
                    </div>
                </section>
            @endif
        </article>

        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
