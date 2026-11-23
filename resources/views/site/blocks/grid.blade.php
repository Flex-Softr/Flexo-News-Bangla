<section class="block block--grid">
    <x-section-title :title="$category->name" :href="$category->url" :color="$category->color" />
    <div class="grid grid--4">
        @foreach ($category->homeArticles as $item)
            <x-article-card :article="$item" size="md" :cat="false" :time="false" />
        @endforeach
    </div>
</section>
