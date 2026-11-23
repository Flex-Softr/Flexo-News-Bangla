{{-- Stories of one place: used for the home widget's first paint and for the JSON feed. --}}
@if ($articles->isEmpty())
    <p class="empty">{{ $location->name }}-এর কোনো সংবাদ এখনও নেই।</p>
@else
    <div class="locfeed__grid">
        @foreach ($articles as $item)
            <x-article-card :article="$item" size="sm" :cat="false" />
        @endforeach
    </div>
    <p class="locfeed__more"><a href="{{ $location->url }}">{{ $location->name }}-এর আরও খবর ›</a></p>
@endif
