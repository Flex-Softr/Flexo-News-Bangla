@php($lead = $category->homeArticles->first())
<section class="block block--lead-side">
    <x-section-title :title="$category->name" :href="$category->url" :color="$category->color" />
    <div class="lead-side">
        <x-article-card :article="$lead" size="lg" :excerpt="true" :cat="false" class="lead-side__lead" />
        <div class="lead-side__list">
            @foreach ($category->homeArticles->slice(1) as $item)
                <x-article-card :article="$item" size="mini" :cat="false" :time="false" />
            @endforeach
        </div>
    </div>
</section>
