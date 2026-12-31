<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_published_articles(): void
    {
        $featured = Article::factory()->featured()->create(['title' => 'প্রধান খবর']);
        Article::factory()->draft()->create(['title' => 'গোপন খসড়া']);

        $this->get('/')
            ->assertOk()
            ->assertSee('প্রধান খবর')
            ->assertDontSee('গোপন খসড়া');
    }

    public function test_article_page_shows_content_and_json_ld(): void
    {
        $article = Article::factory()->create(['title' => 'মেট্রোরেল চালু']);

        $this->get($article->url)
            ->assertOk()
            ->assertSee('মেট্রোরেল চালু')
            ->assertSee('NewsArticle', false);
    }

    public function test_edited_article_does_not_show_updated_time_to_visitors(): void
    {
        $article = Article::factory()->create(['published_at' => now()->subDays(2)]);
        $article->forceFill(['updated_at' => now()])->saveQuietly();

        $this->get($article->url)->assertOk()->assertDontSee('হালনাগাদ')->assertSee('প্রকাশ:')
            ->assertSee('dateModified', false); // still sent to Google in JSON-LD
    }

    public function test_article_lead_image_has_fixed_800x450_frame(): void
    {
        $article = Article::factory()->create(['image_path' => 'articles/any-ratio.jpg']);

        // width/height attributes + CSS aspect-ratio reserve the 16:9 box for any uploaded ratio.
        $this->get($article->url)->assertOk()->assertSee('width="800" height="450"', false);
        $this->assertStringContainsString('aspect-ratio: 16 / 9', file_get_contents(public_path('css/site.css')));
    }

    public function test_old_slug_links_redirect_permanently_to_short_url(): void
    {
        $article = Article::factory()->create();

        $this->get(route('article.show', ['article' => $article->id, 'slug' => 'old-slug']))
            ->assertStatus(301)
            ->assertRedirect($article->url);
    }

    public function test_unpublished_articles_are_404(): void
    {
        $this->get(Article::factory()->draft()->create()->url)->assertNotFound();
        $this->get(Article::factory()->pending()->create()->url)->assertNotFound();
        $this->get(Article::factory()->scheduled()->create()->url)->assertNotFound();
    }

    public function test_category_and_tag_pages(): void
    {
        $category = Category::factory()->create(['name' => 'খেলা', 'slug' => 'খেলা']);
        $article = Article::factory()->create(['category_id' => $category->id, 'title' => 'ক্রিকেট জয়']);
        $tag = Tag::create(['name' => 'ক্রিকেট', 'slug' => 'ক্রিকেট']);
        $article->tags()->attach($tag);

        $this->get($category->url)->assertOk()->assertSee('ক্রিকেট জয়');
        $this->get($tag->url)->assertOk()->assertSee('ক্রিকেট জয়');
    }

    public function test_search(): void
    {
        Article::factory()->create(['title' => 'বাজেট ঘোষণা', 'views_count' => 0]);
        Article::factory()->create(['title' => 'আবহাওয়া খবর', 'views_count' => 0]);

        $this->get('/search?q=বাজেট')->assertOk()->assertSee('বাজেট ঘোষণা')->assertDontSee('আবহাওয়া খবর');
        $this->get('/search?q=%')->assertOk()->assertDontSee('বাজেট ঘোষণা'); // wildcard is escaped
        $this->get('/search?q=a')->assertOk()->assertSee('কমপক্ষে');
    }

    public function test_sitemaps_and_rss(): void
    {
        $article = Article::factory()->create();

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee($article->url, false);
        $this->get('/sitemap-news.xml')->assertOk();
        $this->get('/feed.xml')->assertOk()->assertSee('<rss', false);
    }

    public function test_view_counter_beacon(): void
    {
        $article = Article::factory()->create(['views_count' => 5]);
        $draft = Article::factory()->draft()->create(['views_count' => 0]);

        $this->post(route('article.hit', $article))->assertNoContent();
        $this->post(route('article.hit', $draft))->assertNoContent();

        $this->assertSame(6, $article->fresh()->views_count);
        $this->assertSame(0, $draft->fresh()->views_count);
    }

    public function test_public_pages_set_no_cookies(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertEmpty($response->headers->getCookies(), 'public pages must stay cookie-free for caching');
    }

    public function test_page_cache_hits_then_invalidates_on_content_change(): void
    {
        $article = Article::factory()->create(['title' => 'প্রথম শিরোনাম']);

        $this->get('/')->assertHeader('X-Page-Cache', 'MISS');
        $this->get('/')->assertHeader('X-Page-Cache', 'HIT')->assertSee('প্রথম শিরোনাম');

        $article->update(['title' => 'সংশোধিত শিরোনাম']);

        $this->get('/')->assertHeader('X-Page-Cache', 'MISS')->assertSee('সংশোধিত শিরোনাম');
    }

    public function test_unknown_query_strings_bypass_the_cache(): void
    {
        $response = $this->get('/?utm_source=x')->assertOk();

        $this->assertFalse($response->headers->has('X-Page-Cache'));
    }

    public function test_unknown_route_renders_custom_404(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('পেজটি পাওয়া যায়নি');
    }

    /**
     * Regression test: the array cache used in other tests never serialises, so it
     * hides the "__PHP_Incomplete_Class" problem. The real file driver does not.
     */
    public function test_cached_data_survives_the_file_cache_driver(): void
    {
        $dir = storage_path('framework/testing/cache-'.uniqid());
        config(['cache.default' => 'file', 'cache.stores.file.path' => $dir]);
        app('cache')->forgetDriver('file');

        $article = Article::factory()->featured()->create(['title' => 'ক্যাশ পরীক্ষা', 'views_count' => 9]);

        $service = app(\App\Services\HomepageService::class);
        $first = $service->mostRead();   // writes to disk
        $second = $service->mostRead();  // reads back from disk

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $second);
        $this->assertSame($first->first()->title, $second->first()->title);
        $this->assertSame($article->url, $second->first()->url);
        $this->assertSame('ক্যাশ পরীক্ষা', $service->home()['lead']->title);
        $this->assertSame('ক্যাশ পরীক্ষা', $service->home()['lead']->title);

        \Illuminate\Support\Facades\File::deleteDirectory($dir);
    }
}
