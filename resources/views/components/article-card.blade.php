@props(['article', 'size' => 'md', 'excerpt' => false, 'priority' => false, 'cat' => true, 'time' => true])
{{--
  size: lg (big lead) | md (card) | sm (thumb left) | mini (text left, thumb right) | row (listing with excerpt)
--}}
<article {{ $attributes->class(['card', "card--$size"]) }}>
    @if ($article->image_path)
        <a class="card__media" href="{{ $article->url }}" tabindex="-1" aria-hidden="true">
            <img class="fade" src="{{ $size === 'lg' ? $article->image_url : $article->thumb_url }}"
                 alt="" loading="{{ $priority ? 'eager' : 'lazy' }}" decoding="async"
                 @if ($priority) fetchpriority="high" @endif>
        </a>
    @endif
    <div class="card__body">
        @if ($cat && $article->category)
            <a class="card__cat" href="{{ route('category.show', ['category' => $article->category->slug]) }}">{{ $article->category->name }}</a>
        @endif
        <h3 class="card__title"><a href="{{ $article->url }}">{{ $article->title }}</a></h3>
        @if ($excerpt && $article->excerpt)
            <p class="card__excerpt">{{ $article->excerpt }}</p>
        @endif
        @if ($time)
            <time class="card__time" datetime="{{ $article->published_at?->toIso8601String() }}">{{ bn_ago($article->published_at) }}</time>
        @endif
    </div>
</article>
