<section class="block block--compact">
    <x-section-title :title="$category->name" :href="$category->url" :color="$category->color" />
    <div class="compact">
        @foreach ($category->homeArticles as $item)
            <x-article-card :article="$item" size="mini" :cat="false" :time="false" />
        @endforeach
    </div>
</section>
