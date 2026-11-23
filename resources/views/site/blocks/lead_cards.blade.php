@php($lead = $category->homeArticles->first())
<section class="block block--lead-cards">
    <x-section-title :title="$category->name" :href="$category->url" :color="$category->color" />
    <div class="lead-cards">
        <x-article-card :article="$lead" size="lg" :excerpt="true" :cat="false" class="lead-cards__lead" />
        <div class="lead-cards__grid">
            @foreach ($category->homeArticles->slice(1) as $item)
                <x-article-card :article="$item" size="md" :cat="false" :time="false" />
            @endforeach
        </div>
    </div>
</section>
