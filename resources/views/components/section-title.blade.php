@props(['title', 'href' => null, 'color' => null, 'tag' => 'h2'])
<div class="section-head" @if ($color) style="--sec:{{ $color }}" @endif>
    <{{ $tag }} class="section-head__title">@if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</{{ $tag }}>
    @if ($href)<a class="section-head__more" href="{{ $href }}">এই বিভাগের সব খবর <span aria-hidden="true">›</span></a>@endif
</div>
