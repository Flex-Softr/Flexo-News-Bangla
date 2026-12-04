@extends('layouts.site')

@section('content')
    <div class="{{ \App\Support\Sidebar::layoutClass('other') }}">
        <article class="layout__main story">
            <nav class="breadcrumb" aria-label="breadcrumb"><a href="{{ route('home') }}">প্রচ্ছদ</a> › <a href="{{ route('videos') }}">ভিডিও</a></nav>
            <h1 class="story__title">{{ $video->title }}</h1>

            {{-- Click-to-play facade: the heavy YouTube/Facebook player only loads when the visitor asks for it. --}}
            <div class="player" data-embed="{{ $video->embed_url }}">
                @if ($video->thumb_url)<img src="{{ $video->thumb_url }}" alt="" fetchpriority="high">@endif
                <button type="button" class="player__btn" aria-label="ভিডিও চালান">
                    @svg('fas-play', 'i i--xl')
                </button>
            </div>
            <noscript><p><a href="{{ $video->video_url }}" rel="noopener nofollow">ভিডিওটি দেখুন ↗</a></p></noscript>

            <p class="story__meta"><time datetime="{{ $video->published_at?->toIso8601String() }}">{{ bn_datetime($video->published_at) }}</time></p>
            @if ($video->description)
                <div class="story__body"><p>{!! nl2br(e($video->description)) !!}</p></div>
            @endif

            @if ($more->isNotEmpty())
                <x-section-title title="আরও ভিডিও" :href="route('videos')" />
                <div class="vgrid vgrid--page">
                    @foreach ($more as $item)
                        @include('partials.video-card', ['video' => $item])
                    @endforeach
                </div>
            @endif
        </article>
        @if (\App\Support\Sidebar::on('other'))
            <aside class="layout__side">
                @include('partials.sidebar')
            </aside>
        @endif
    </div>
@endsection
