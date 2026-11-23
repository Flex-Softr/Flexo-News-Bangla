@extends('layouts.site')

@section('content')
    <div class="layout">
        <div class="layout__main">
            <x-section-title title="ভিডিও" />
            <div class="vgrid vgrid--page" data-list>
                @forelse ($videos as $video)
                    @include('partials.video-card', ['video' => $video])
                @empty
                    <p class="empty">এখনও কোনো ভিডিও নেই।</p>
                @endforelse
            </div>
            {{ $videos->links() }}
        </div>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
