@extends('layouts.site')

@section('content')
    <div class="layout">
        <div class="layout__main">
            <x-section-title :title="$category->name" :color="$category->color" />
            @if ($category->description)
                <p class="muted">{{ $category->description }}</p>
            @endif

            @if ($subcategories->isNotEmpty())
                <p class="subcats">@foreach ($subcategories as $sub)<a href="{{ route('category.show', ['category' => $sub->slug]) }}">{{ $sub->name }}</a>@endforeach</p>
            @endif

            <div class="list" data-list>
                @forelse ($articles as $item)
                    <x-article-card :article="$item" size="row" :excerpt="true" :cat="false" />
                @empty
                    <p class="empty">এই বিভাগে এখনও কোনো সংবাদ নেই।</p>
                @endforelse
            </div>

            {{ $articles->links() }}
        </div>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
