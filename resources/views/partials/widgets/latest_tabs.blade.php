@php($home = app(\App\Services\HomepageService::class))
<section class="widget" data-tabs>
    <div class="tabs" role="tablist">
        <button type="button" role="tab" class="is-active" data-tab="latest">সর্বশেষ</button>
        <button type="button" role="tab" data-tab="popular">জনপ্রিয়</button>
    </div>
    <ol class="rank" data-panel="latest">
        @foreach ($home->latest(6) as $item)<li><a href="{{ $item->url }}">{{ $item->title }}</a></li>@endforeach
    </ol>
    <ol class="rank" data-panel="popular" hidden>
        @forelse ($home->mostRead() as $item)<li><a href="{{ $item->url }}">{{ $item->title }}</a></li>@empty
            <li class="muted">এখনও তথ্য নেই।</li>
        @endforelse
    </ol>
</section>
