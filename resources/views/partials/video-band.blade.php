@if ($videos->isNotEmpty())
    <section class="band" aria-label="ভিডিও">
        <div class="band__head">
            <h2 class="band__title"><a href="{{ route('videos') }}">@svg('fas-play', 'i') ভিডিও</a></h2>
            <a class="band__more" href="{{ route('videos') }}">সব ভিডিও ›</a>
        </div>
        <div class="vgrid">
            @foreach ($videos as $video)
                @include('partials.video-card', ['video' => $video])
            @endforeach
        </div>
    </section>
@endif
