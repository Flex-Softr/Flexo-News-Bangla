@extends('layouts.site')

@section('content')
    @if ($breaking->isNotEmpty())
        <section class="ticker" aria-label="ব্রেকিং নিউজ">
            <span class="ticker__label">ব্রেকিং</span>
            <div class="ticker__items">
                @foreach ($breaking as $item)
                    <a href="{{ $item->url }}">{{ $item->title }}</a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($featured->isNotEmpty())
        <section class="hero">
            <x-article-card :article="$featured->first()" size="lg" :excerpt="true" :priority="true" class="hero__main" />
            <div class="hero__side">
                @foreach ($featured->slice(1) as $item)
                    <x-article-card :article="$item" size="sm" />
                @endforeach
            </div>
        </section>
    @endif

    <div class="layout">
        <div class="layout__main">
            <section>
                <h2 class="section-title">সর্বশেষ</h2>
                <div class="list">
                    @foreach ($latest as $item)
                        <x-article-card :article="$item" size="row" :excerpt="true" />
                    @endforeach
                </div>
            </section>

            @foreach ($blocks as $block)
                <section class="block">
                    <h2 class="section-title">
                        <a href="{{ route('category.show', ['category' => $block->slug]) }}">{{ $block->name }}</a>
                    </h2>
                    <div class="grid grid--4">
                        @foreach ($block->homeArticles as $item)
                            <x-article-card :article="$item" size="md" />
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
