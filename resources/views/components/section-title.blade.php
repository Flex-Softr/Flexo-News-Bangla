@props(['title', 'href' => null, 'color' => null])
<div class="section-head" @if ($color) style="--sec:{{ $color }}" @endif>
    <h2 class="section-head__title">@if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</h2>
    @if ($href)<a class="section-head__more" href="{{ $href }}">এই বিভাগের সব খবর <span aria-hidden="true">›</span></a>@endif
</div>
