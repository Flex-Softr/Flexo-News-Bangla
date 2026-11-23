@include('partials.ad', ['slot' => 'sidebar'])

@unless ($noArchive ?? false)
    @include('partials.archive-widget')
@endunless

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
