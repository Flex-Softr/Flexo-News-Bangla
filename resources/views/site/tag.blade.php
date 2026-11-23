@extends('layouts.site')

@section('content')
    <div class="layout">
        <div class="layout__main">
            <h1 class="section-title section-title--page">#{{ $tag->name }}</h1>

            @forelse ($articles as $item)
                <x-article-card :article="$item" size="row" :excerpt="true" />
            @empty
                <p class="empty">এই ট্যাগে কোনো সংবাদ নেই।</p>
            @endforelse

            {{ $articles->links() }}
        </div>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
