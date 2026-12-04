@php($cats = app(\App\Services\HomepageService::class)->menu())
@if ($cats->isNotEmpty())
    <section class="widget">
        <h2 class="widget__title">বিভাগ</h2>
        <ul class="catlist">
            @foreach ($cats as $c)
                <li><a href="{{ route('category.show', ['category' => $c->slug]) }}">{{ $c->name }}</a></li>
            @endforeach
        </ul>
    </section>
@endif
