<a class="vcard" href="{{ $video->url }}">
    <span class="vcard__media">
        @if ($video->thumb_url)<img class="fade" src="{{ $video->thumb_url }}" alt="" loading="lazy" decoding="async">@endif
        <span class="play" aria-hidden="true">@svg('fas-play', 'i')</span>
    </span>
    <span class="vcard__title">{{ $video->title }}</span>
</a>
