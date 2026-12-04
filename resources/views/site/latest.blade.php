@extends('layouts.site')

@section('content')
    <div class="{{ \App\Support\Sidebar::layoutClass('category') }}">
        <div class="layout__main">
            <x-section-title :title="$title" />
            <div class="list" data-list>
                @forelse ($articles as $item)
                    <x-article-card :article="$item" size="row" :excerpt="true" />
                @empty
                    <p class="empty">এখনও কোনো সংবাদ নেই।</p>
                @endforelse
            </div>
            {{ $articles->links() }}
        </div>
        @if (\App\Support\Sidebar::on('category'))
            <aside class="layout__side">
                @include('partials.sidebar')
            </aside>
        @endif
    </div>
@endsection
