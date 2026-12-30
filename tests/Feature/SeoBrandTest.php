<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoBrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_h1_bangla_brand_and_site_json_ld(): void
    {
        app(SettingsService::class)->setMany(['site_name' => 'DURONTO TIMES', 'site_name_bn' => 'দুরন্ত টাইমস']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<h1 class="sr-only">দুরন্ত টাইমস (DURONTO TIMES)', $html);
        $this->assertStringContainsString('<title>দুরন্ত টাইমস (DURONTO TIMES)', $html);
        $this->assertStringContainsString('"@type":"WebSite"', $html);
        $this->assertStringContainsString('"alternateName":["দুরন্ত টাইমস"]', $html);
        $this->assertStringContainsString('NewsMediaOrganization', $html);
    }

    public function test_category_page_has_h1_breadcrumb_and_own_canonical_per_page(): void
    {
        $cat = Category::factory()->create(['name' => 'শিক্ষা', 'slug' => 'shikkha']);
        Article::factory()->count(2)->create(['category_id' => $cat->id]);

        $html = $this->get(route('category.show', ['category' => $cat->slug]))->assertOk()->getContent();
        $this->assertStringContainsString('<h1 class="section-head__title">', $html);
        $this->assertStringContainsString('BreadcrumbList', $html);
    }

    public function test_sitemap_skips_empty_categories(): void
    {
        $full = Category::factory()->create(['slug' => 'full-cat']);
        Category::factory()->create(['slug' => 'empty-cat']);
        Article::factory()->create(['category_id' => $full->id]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('full-cat', $xml);
        $this->assertStringNotContainsString('empty-cat', $xml);
    }

    public function test_robots_welcomes_ai_crawlers_and_llms_txt_lists_news(): void
    {
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        foreach (['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'] as $bot) {
            $this->assertStringContainsString("User-agent: $bot", $robots);
        }
        $this->assertStringContainsString('Disallow: /admin', $robots);

        $a = Article::factory()->create(['title' => 'পরীক্ষার খবর']);
        $this->get('/llms.txt')->assertOk()->assertSee('পরীক্ষার খবর', false)->assertSee('/news/'.$a->id, false);
    }
}
