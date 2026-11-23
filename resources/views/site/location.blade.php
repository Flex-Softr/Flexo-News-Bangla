@extends('layouts.site')

@section('content')
    <div class="layout">
        <div class="layout__main">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('home') }}">প্রচ্ছদ</a>
                @foreach ($trail as $t)
                    › @if ($loop->last)<span>{{ $t->name }}</span>@else<a href="{{ $t->url }}">{{ $t->name }}</a>@endif
                @endforeach
            </nav>
            <x-section-title :title="$location->name" />

            @if ($children->isNotEmpty())
                <p class="subcats">@foreach ($children as $c)<a href="{{ $c->url }}">{{ $c->name }}</a>@endforeach</p>
            @endif

            <div class="list" data-list>
                @forelse ($articles as $item)
                    <x-article-card :article="$item" size="row" :excerpt="true" />
                @empty
                    <p class="empty">এই এলাকার কোনো সংবাদ এখনও নেই।</p>
                @endforelse
            </div>
            {{ $articles->links() }}
        </div>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
