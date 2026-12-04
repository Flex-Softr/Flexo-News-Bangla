@extends('layouts.site')

@section('content')
    <div class="{{ \App\Support\Sidebar::layoutClass('other') }}">
        <div class="layout__main">
            <x-section-title title="আর্কাইভ" />
            <div class="archive-page">
                @include('partials.archive-form')
            </div>

            @if ($articles)
                <p class="muted archive-summary">
                    @if (! empty($f['q'])) “{{ $f['q'] }}” @endif
                    @if ($location) {{ $location->fullName() }} @endif
                    @if ($category) {{ $location ? '·' : '' }} {{ $category->name }} @endif
                    @if (! empty($f['date_from']) || ! empty($f['date_to']))
                        · {{ ! empty($f['date_from']) ? bn_date(\Illuminate\Support\Carbon::parse($f['date_from'])) : 'শুরু' }} – {{ ! empty($f['date_to']) ? bn_date(\Illuminate\Support\Carbon::parse($f['date_to'])) : 'আজ' }}
                    @endif
                    — মোট {{ bn_digits($articles->total()) }}টি সংবাদ
                    · <a href="{{ route('archive') }}">ফিল্টার মুছুন</a>
                </p>
                <div class="list" data-list>
                    @forelse ($articles as $item)
                        <x-article-card :article="$item" size="row" :excerpt="true" />
                    @empty
                        <p class="empty">এই শর্তে কোনো সংবাদ পাওয়া যায়নি।</p>
                    @endforelse
                </div>
                {{ $articles->links() }}
            @else
                <p class="empty">শিরোনাম লিখে, বা তারিখ, এলাকা, বিভাগ বেছে "খুঁজুন" চাপুন।</p>
            @endif
        </div>
        @if (\App\Support\Sidebar::on('other'))
            <aside class="layout__side">
                @include('partials.sidebar')
            </aside>
        @endif
    </div>
@endsection
