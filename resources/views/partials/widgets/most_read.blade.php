@php($mostRead = app(\App\Services\HomepageService::class)->mostRead())
@if ($mostRead->isNotEmpty())
    <section class="widget">
        <h2 class="widget__title">সর্বাধিক পঠিত</h2>
        <ol class="rank">
            @foreach ($mostRead as $item)
                <li><a href="{{ $item->url }}">{{ $item->title }}</a></li>
            @endforeach
        </ol>
    </section>
@endif
