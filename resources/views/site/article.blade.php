@extends('layouts.site')

@section('content')
    @if ($preview ?? false)
        <div class="preview-banner">প্রিভিউ মোড — এই সংবাদটি এখনও সবার জন্য প্রকাশিত নয়।
            <a href="{{ route('admin.articles.edit', $article) }}">সম্পাদনায় ফিরুন</a>
        </div>
    @endif

    <div class="{{ \App\Support\Sidebar::layoutClass('article') }}">
        <article class="layout__main story"
                 @unless ($preview ?? false) data-hit-url="{{ route('article.hit', $article) }}" @endunless>
            <header class="print-head" aria-hidden="true">
                @if ($pl = upload_url(setting('logo')))<img src="{{ $pl }}" alt="" height="44">@endif
                <strong>{{ setting('site_name') }}</strong>
                <span>{{ $article->category->name }}</span>
            </header>

            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">প্রচ্ছদ</a> ›
                <a href="{{ route('category.show', ['category' => $article->category->slug]) }}">{{ $article->category->name }}</a>
                @if ($article->categories->isNotEmpty())
                    <span class="breadcrumb__also">| আরও: @foreach ($article->categories as $extra)<a href="{{ route('category.show', ['category' => $extra->slug]) }}">{{ $extra->name }}</a>@if (! $loop->last), @endif @endforeach</span>
                @endif
            </nav>

            @include('partials.ad', ['slot' => 'article_top'])

            <h1 class="story__title">{{ $article->title }}</h1>

            @php
                $rep = $article->reporter;
                $byName = $rep?->name ?? setting('byline_default_name');
                $byRole = $rep ? $rep->designation : setting('byline_default_designation');
                $byPic = $rep ? $rep->avatar_url : (upload_url(setting('byline_default_photo')) ?: upload_url(setting('favicon')));
            @endphp
            @if (filled($byName))
                <div class="byline">
                    <span class="byline__pic" aria-hidden="true">@if ($byPic)<img src="{{ $byPic }}" alt="" width="48" height="48" loading="lazy">@elseif ($rep){{ mb_substr($byName, 0, 1) }}@else @svg('fas-newspaper', 'ico')@endif</span>
                    <span class="byline__who">
                        <strong class="byline__name">{{ $byName }}</strong>
                        @if (filled($byRole))<span class="byline__role">{{ $byRole }}</span>@endif
                    </span>
                </div>
            @endif

            <p class="story__meta">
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
                         width="800" height="450" fetchpriority="high" decoding="async">
                    @if ($article->image_caption)
                        <figcaption>{{ $article->image_caption }}</figcaption>
                    @endif
                </figure>
            @endif

            {{-- Body is sanitised on save by App\Support\HtmlSanitizer, so raw output is intentional. --}}
            <div class="story__body">{!! $article->body !!}</div>

            @include('partials.ad', ['slot' => 'article_bottom'])

            <footer class="print-foot" aria-hidden="true">
                <p>মূল সংবাদ: <span class="print-foot__url">{{ urldecode($article->url) }}</span></p>
                <p>{{ setting('footer_text') ?: '© '.bn_digits(now()->year).' '.setting('site_name').'। সর্বস্বত্ব সংরক্ষিত।' }}</p>
                <p>প্রিন্টের তারিখ: <span data-print-date></span></p>
            </footer>

            @if ($article->tags->isNotEmpty())
                <p class="story__tags">
                    @foreach ($article->tags as $tag)
                        <a href="{{ route('tag.show', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                    @endforeach
                </p>
            @endif

            @php
                $shareUrl = urlencode($article->url);
                $shareText = urlencode($article->title);
            @endphp
            <section class="sharebox" aria-label="শেয়ার ও ডাউনলোড">
                <h2 class="sr-only">সংবাদটি শেয়ার করুন বা সংরক্ষণ করুন</h2>
                <div class="sharebox__main">
                    <button type="button" class="btn-card" data-card-download data-card="{{ json_encode($article->cardData(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                        @svg('fas-download', 'i')
                        <span data-label>ফটো কার্ড ডাউনলোড (JPG)</span>
                    </button>
                    <button type="button" class="btn-share" data-native-share data-url="{{ $article->url }}" data-title="{{ $article->title }}" title="শেয়ার করুন" hidden>@svg('fas-share-nodes', 'i')<span class="sr-only">শেয়ার করুন</span></button>
                </div>
                <div class="sharebox__links">
                    <a class="s-fb" title="Facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener nofollow">@svg('fab-facebook-f', 'i')<span class="sr-only">Facebook</span></a>
                    <a class="s-wa" title="WhatsApp" href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}" target="_blank" rel="noopener nofollow">@svg('fab-whatsapp', 'i')<span class="sr-only">WhatsApp</span></a>
                    <a class="s-tg" title="Telegram" href="https://t.me/share/url?url={{ $shareUrl }}&text={{ $shareText }}" target="_blank" rel="noopener nofollow">@svg('fab-telegram', 'i')<span class="sr-only">Telegram</span></a>
                    <a class="s-x" title="X" href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareText }}" target="_blank" rel="noopener nofollow">@svg('fab-x-twitter', 'i')<span class="sr-only">X</span></a>
                    <a class="s-in" title="LinkedIn" href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener nofollow">@svg('fab-linkedin-in', 'i')<span class="sr-only">LinkedIn</span></a>
                    <a class="s-mail" title="ইমেইল" href="mailto:?subject={{ $shareText }}&body={{ $shareUrl }}">@svg('fas-envelope', 'i')<span class="sr-only">ইমেইল</span></a>
                    <button type="button" class="s-copy" title="লিংক কপি" data-copy="{{ $article->url }}">@svg('fas-link', 'i')<span class="sr-only">লিংক কপি</span></button>
                    @if (setting('show_print_button'))
                        <button type="button" class="s-print" title="প্রিন্ট" data-print>@svg('fas-print', 'i')<span class="sr-only">প্রিন্ট</span></button>
                    @endif
                </div>
            </section>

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

        @if (\App\Support\Sidebar::on('article'))
            <aside class="layout__side">
                @include('partials.sidebar')
            </aside>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/photocard.js') }}?v={{ filemtime(public_path('js/photocard.js')) }}" defer></script>
@endpush
