@extends('layouts.site')

@section('content')
    <div class="layout">
        <div class="layout__main">
            <h1 class="section-title section-title--page">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="muted">{{ $category->description }}</p>
            @endif

            @forelse ($articles as $item)
                <x-article-card :article="$item" size="row" :excerpt="true" />
            @empty
                <p class="empty">এই বিভাগে এখনও কোনো সংবাদ নেই।</p>
            @endforelse

            {{ $articles->links() }}
        </div>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
