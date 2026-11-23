<a class="vcard" href="{{ $video->url }}">
    <span class="vcard__media">
        @if ($video->thumb_url)<img class="fade" src="{{ $video->thumb_url }}" alt="" loading="lazy" decoding="async">@endif
        <span class="play" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
    </span>
    <span class="vcard__title">{{ $video->title }}</span>
</a>
