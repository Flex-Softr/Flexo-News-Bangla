<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Location;
use App\Models\User;
use App\Services\LocationImporter;
use App\Services\LocationTree;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function csv(string $text): array
    {
        return app(LocationImporter::class)->import($text);
    }

    public function test_csv_builds_a_tree_of_any_depth_and_is_safe_to_repeat(): void
    {
        $r = $this->csv("খুলনা,খুলনা,দাকোপ,সুতারখালী,১ নং ওয়ার্ড\nখুলনা,বাগেরহাট\nবরিশাল\n");
        $this->assertSame(7, $r['created']);

        $ward = Location::where('name', '১ নং ওয়ার্ড')->firstOrFail();
        $this->assertSame(4, $ward->depth);
        $this->assertSame('খুলনা › খুলনা › দাকোপ › সুতারখালী › ১ নং ওয়ার্ড', $ward->fullName());

        $again = $this->csv("খুলনা,খুলনা,দাকোপ\nখুলনা,বাগেরহাট\n");
        $this->assertSame(0, $again['created']);
        $this->assertSame(7, Location::count());
    }

    public function test_same_name_in_different_places_gets_its_own_slug(): void
    {
        $this->csv("খুলনা,খুলনা\nবরিশাল,বরিশাল\n"); // division and district with one name
        $this->assertSame(4, Location::count());
        $this->assertSame(4, Location::pluck('slug')->unique()->count());
    }

    public function test_bangladesh_defaults_are_8_divisions_and_64_districts(): void
    {
        $this->actingAs($this->admin())->post(route('admin.locations.import.defaults'))->assertRedirect();
        $this->assertSame(8, Location::where('depth', 0)->count());
        $this->assertSame(64, Location::where('depth', 1)->count());
    }

    public function test_depth_is_limited(): void
    {
        $this->expectException(\DomainException::class);
        $tree = app(LocationTree::class);
        $p = null;
        for ($i = 0; $i <= LocationTree::MAX_DEPTH; $i++) {
            $p = $tree->create("স্তর $i", $p);
        }
    }

    public function test_location_page_includes_everything_below_it(): void
    {
        $this->csv("খুলনা,খুলনা,দাকোপ\nখুলনা,বাগেরহাট\nসিলেট\n");
        $article = Article::factory()->create(['title' => 'দাকোপের খবর']);
        $other = Article::factory()->create(['title' => 'সিলেটের খবর']);
        $article->locations()->sync([Location::where('name', 'দাকোপ')->first()->id]);
        $other->locations()->sync([Location::where('name', 'সিলেট')->first()->id]);

        $page = $this->get(Location::where('name', 'খুলনা')->where('depth', 0)->first()->url)->assertOk();
        $list = explode('<aside', explode('data-list', $page->getContent())[1])[0]; // the story list only, not the sidebar
        $this->assertStringContainsString('দাকোপের খবর', $list);
        $this->assertStringNotContainsString('সিলেটের খবর', $list);
        $this->get(Location::where('name', 'দাকোপ')->first()->url)->assertOk()->assertSee('দাকোপের খবর');
    }

    public function test_feed_json_returns_children_and_stories(): void
    {
        $this->csv("খুলনা,খুলনা\nখুলনা,বাগেরহাট\n");
        $div = Location::where('depth', 0)->first();
        Article::factory()->create(['title' => 'বিভাগীয় খবর'])->locations()->sync([Location::where('name', 'বাগেরহাট')->first()->id]);

        $json = $this->getJson(route('location.feed', $div->id))->assertOk()->json();
        $this->assertCount(2, $json['children']);
        $this->assertStringContainsString('বিভাগীয় খবর', $json['html']);

        $this->getJson(route('location.feed'))->assertOk()->assertJsonPath('children.0.name', 'খুলনা');
    }

    public function test_news_form_saves_locations_and_can_require_them(): void
    {
        $this->csv("খুলনা,খুলনা\n");
        $place = Location::where('depth', 1)->first();
        $cat = \App\Models\Category::factory()->create();
        $payload = ['title' => 'এলাকার সংবাদ', 'body' => str_repeat('সংবাদের বিস্তারিত লেখা। ', 5), 'status' => 'published', 'category_id' => $cat->id];

        $this->actingAs($this->admin())->post(route('admin.articles.store'), $payload + ['location_ids' => [$place->id]])->assertRedirect();
        $this->assertSame([$place->id], Article::firstOrFail()->locations()->pluck('locations.id')->all());

        app(\App\Services\SettingsService::class)->setMany(['locations_required' => true]);
        $this->post(route('admin.articles.store'), $payload)->assertSessionHasErrors('location_ids');
    }

    public function test_archive_filters_by_date_place_and_category(): void
    {
        $this->csv("খুলনা,খুলনা\nসিলেট\n");
        $khulna = Location::where('depth', 1)->first();
        $old = Article::factory()->create(['title' => 'পুরোনো খুলনার খবর', 'published_at' => '2026-03-10 10:00:00']);
        $old->locations()->sync([$khulna->id]);
        Article::factory()->create(['title' => 'নতুন খবর', 'published_at' => '2026-11-01 10:00:00']);

        $this->get(route('archive', ['date_from' => '2026-03-01', 'date_to' => '2026-03-31']))->assertSee('পুরোনো খুলনার খবর')->assertDontSee('নতুন খবর');
        $this->get(route('archive', ['location' => $khulna->id]))->assertSee('পুরোনো খুলনার খবর')->assertDontSee('নতুন খবর');
        $this->get(route('archive', ['date_from' => 'nonsense']))->assertOk(); // ignored, not an error page
        $this->get(route('archive'))->assertOk()->assertSee('খুঁজুন');
    }

    public function test_home_shows_the_area_section_when_places_exist(): void
    {
        $this->get('/')->assertDontSee('data-locwidget', false);
        $this->csv("খুলনা,খুলনা\nসিলেট\n");
        app(\App\Services\PageCache::class)->flush();
        $this->get('/')->assertSee('data-locwidget', false)->assertSee('এলাকার খবর');

        app(\App\Services\SettingsService::class)->setMany(['home_loc_enabled' => false]);
        $this->get('/')->assertDontSee('data-locwidget', false);
    }

    /** Regression: on the real (file) cache driver an object that is not whitelisted comes back as __PHP_Incomplete_Class and the home page 500s. */
    public function test_cached_home_data_survives_the_file_cache(): void
    {
        config(['cache.default' => 'file', 'cache.stores.file.path' => sys_get_temp_dir().'/portal-cache-'.uniqid()]);
        \Illuminate\Support\Facades\Cache::purge('file');

        $this->csv("খুলনা,খুলনা\nসিলেট\n");
        $home = app(\App\Services\HomepageService::class);
        $home->home();             // fills the cache
        $again = $home->home();    // read back through unserialize()

        $widget = collect($again['sections'])->firstWhere('type', 'location');
        $this->assertInstanceOf(Location::class, $widget['data']['first']['location']);
        $this->assertInstanceOf(Location::class, $home->locationFeed(Location::first())['location']);
    }
}
