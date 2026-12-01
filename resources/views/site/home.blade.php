@extends('layouts.site')

@section('content')
    @if (setting('show_breaking') && $breaking->isNotEmpty())
        <section class="ticker" aria-label="ব্রেকিং নিউজ">
            <span class="ticker__label">ব্রেকিং</span>
            {{-- Auto-scrolling headline strip (pure CSS). The list is printed twice so the loop has no gap; the copy is hidden from screen readers. --}}
            <div class="ticker__items" style="--ticker-time: {{ max(20, $breaking->count() * 9) }}s">
                <div class="ticker__track">
                    @foreach (['', 'copy'] as $copy)
                        <div class="ticker__group" @if ($copy) aria-hidden="true" @endif>
                            @foreach ($breaking as $item)
                                <a href="{{ $item->url }}" @if ($copy) tabindex="-1" @endif>{{ $item->title }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @php($heroAd = trim(view('partials.ad', ['slot' => 'home_hero'])->render()))

    @if ($lead)
        <section @class(['top', 'top--ad' => $heroAd !== ''])>
            <article class="top__lead">
                <a class="top__media" href="{{ $lead->url }}">
                    <img class="fade" src="{{ $lead->image_url }}" alt="" fetchpriority="high" decoding="async">
                </a>
                <div class="top__text">
                    @if ($lead->category)<a class="top__cat" href="{{ $lead->category->url }}">{{ $lead->category->name }} /</a>@endif
                    <h2><a href="{{ $lead->url }}">{{ $lead->title }}</a></h2>
                    @if ($lead->excerpt)<p>{{ $lead->excerpt }}</p>@endif
                </div>
            </article>
            @if ($second)
                <x-article-card :article="$second" size="lg" :excerpt="false" :priority="true" :cat="false" :time="false" class="top__second" />
            @endif
            @if ($heroAd !== '')
                <div class="top__ad">{!! $heroAd !!}</div>
            @endif
        </section>

        <div class="grid grid--4 cards-row">
            @foreach ($cards as $item)
                <x-article-card :article="$item" size="md" :cat="false" :time="false" />
            @endforeach
        </div>
    @endif

    <div class="layout">
        <div class="layout__main">
            <x-section-title title="সর্বশেষ" />
            <div class="list">
                @foreach ($latest as $i => $item)
                    <x-article-card :article="$item" size="row" :excerpt="$i < 2" />
                @endforeach
            </div>
        </div>
        <aside class="layout__side">
            @include('partials.ad', ['slot' => 'sidebar'])
            @include('partials.archive-widget')

            <section class="widget" data-tabs>
                <div class="tabs" role="tablist">
                    <button type="button" role="tab" class="is-active" data-tab="latest">সর্বশেষ</button>
                    <button type="button" role="tab" data-tab="popular">জনপ্রিয়</button>
                </div>
                <ol class="rank" data-panel="latest">
                    @foreach ($latest->take(6) as $item)<li><a href="{{ $item->url }}">{{ $item->title }}</a></li>@endforeach
                </ol>
                <ol class="rank" data-panel="popular" hidden>
                    @forelse ($mostRead as $item)<li><a href="{{ $item->url }}">{{ $item->title }}</a></li>@empty
                        <li class="muted">এখনও তথ্য নেই।</li>
                    @endforelse
                </ol>
            </section>
        </aside>
    </div>

    @foreach ($sections as $section)
        @switch($section['type'])
            @case('video')
                @include('partials.video-band', ['videos' => $videos])
                @break
            @case('location')
                @include('site.blocks.location', ['data' => $section['data']])
                @break
            @case('ad')
                @include('partials.ad', ['slot' => 'home_between', 'index' => $section['index']])
                @break
            @case('compact')
                <div class="compact-row">
                    @foreach ($section['categories'] as $category)
                        @include('site.blocks.compact', ['category' => $category])
                    @endforeach
                </div>
                @break
            @default
                @include('site.blocks.'.$section['category']->home_layout->value, ['category' => $section['category']])
        @endswitch
    @endforeach
@endsection
