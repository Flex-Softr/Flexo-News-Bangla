@extends('layouts.site')

@section('content')
    <div class="{{ \App\Support\Sidebar::layoutClass('other') }}">
        <div class="layout__main">
            <x-section-title title="অনুসন্ধান" />

            @if ($articles === null)
                <p class="muted">কমপক্ষে ২ অক্ষরের শব্দ লিখে খুঁজুন।</p>
            @else
                <p class="muted">“{{ $term }}” — {{ bn_digits($articles->total()) }}টি ফলাফল</p>

                <div class="list" data-list>

                @forelse ($articles as $item)
                    <x-article-card :article="$item" size="row" :excerpt="true" />
                @empty
                    <p class="empty">কোনো সংবাদ পাওয়া যায়নি।</p>
                @endforelse

                </div>

                {{ $articles->links() }}
            @endif
        </div>
        @if (\App\Support\Sidebar::on('other'))
            <aside class="layout__side">
                @include('partials.sidebar')
            </aside>
        @endif
    </div>
@endsection
