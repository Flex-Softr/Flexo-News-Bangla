@extends('layouts.site')

@section('content')
    <div class="layout">
        <div class="layout__main">
            <h1 class="section-title section-title--page">অনুসন্ধান</h1>

            @if ($articles === null)
                <p class="muted">কমপক্ষে ২ অক্ষরের শব্দ লিখে খুঁজুন।</p>
            @else
                <p class="muted">“{{ $term }}” — {{ bn_digits($articles->total()) }}টি ফলাফল</p>

                @forelse ($articles as $item)
                    <x-article-card :article="$item" size="row" :excerpt="true" />
                @empty
                    <p class="empty">কোনো সংবাদ পাওয়া যায়নি।</p>
                @endforelse

                {{ $articles->links() }}
            @endif
        </div>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
