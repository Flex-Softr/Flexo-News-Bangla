<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\MenuItem;
use App\Models\User;
use App\Services\LocationImporter;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function save(array $rows, string $mode = 'custom')
    {
        return $this->actingAs($this->admin())->put(route('admin.menu.update'), ['menu_mode' => $mode, 'tree' => json_encode($rows)]);
    }

    public function test_auto_menu_nests_sub_categories_and_ends_with_videos(): void
    {
        $sports = Category::factory()->create(['name' => 'খেলা']);
        Category::factory()->create(['name' => 'ক্রিকেট', 'parent_id' => $sports->id]);

        $tree = app(NavigationService::class)->tree();
        $this->assertSame('সর্বশেষ', $tree[0]['label']);
        $this->assertSame('খেলা', $tree[1]['label']);
        $this->assertSame('ক্রিকেট', $tree[1]['children'][0]['label']);
        $this->assertSame('ভিডিও', end($tree)['label']);

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('data-subtpl', $html); // the drop-down is on the page
        $this->assertStringContainsString('ক্রিকেট', $html);
    }

    public function test_custom_menu_builds_three_levels_from_categories_places_and_links(): void
    {
        $cat = Category::factory()->create(['name' => 'রাজনীতি']);
        app(LocationImporter::class)->import("খুলনা,খুলনা\n");
        $loc = Location::where('depth', 1)->first();

        $this->save([
            ['type' => 'category', 'ref' => $cat->id, 'label' => 'নীতি', 'depth' => 0],
            ['type' => 'location', 'ref' => $loc->id, 'label' => '', 'depth' => 1],
            ['type' => 'link', 'ref' => null, 'label' => 'যোগাযোগ', 'url' => '/contact', 'depth' => 2, 'new_tab' => true],
            ['type' => 'link', 'ref' => null, 'label' => 'বাইরের সাইট', 'url' => 'https://example.com', 'depth' => 0],
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, MenuItem::count());
        $tree = app(NavigationService::class)->tree();
        $this->assertCount(2, $tree);
        $this->assertSame('নীতি', $tree[0]['label']);                              // own label wins
        $this->assertSame('খুলনা', $tree[0]['children'][0]['label']);              // place name
        $this->assertSame('যোগাযোগ', $tree[0]['children'][0]['children'][0]['label']);
        $this->assertTrue($tree[0]['children'][0]['children'][0]['new_tab']);

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('যোগাযোগ', $html);
    }

    public function test_bad_menus_are_rejected_and_the_old_menu_survives(): void
    {
        $cat = Category::factory()->create();
        $this->save([['type' => 'category', 'ref' => $cat->id, 'label' => '', 'depth' => 0]])->assertSessionHasNoErrors();

        $bad = [
            [['type' => 'category', 'ref' => $cat->id, 'depth' => 1]],                                       // starts deeper than 0
            [['type' => 'category', 'ref' => $cat->id, 'depth' => 0], ['type' => 'category', 'ref' => $cat->id, 'depth' => 2]], // skips a level
            [['type' => 'category', 'ref' => $cat->id, 'depth' => 3]],                                       // too deep
            [['type' => 'category', 'ref' => 99999, 'depth' => 0]],                                          // unknown category
            [['type' => 'link', 'label' => 'x', 'url' => 'javascript:alert(1)', 'depth' => 0]],              // unsafe url
            [['type' => 'link', 'label' => '', 'url' => '/x', 'depth' => 0]],                                // no label
            [['type' => 'weird', 'depth' => 0]],
        ];
        foreach ($bad as $rows) {
            $this->save($rows)->assertSessionHasErrors('tree');
        }
        $this->assertSame(1, MenuItem::count()); // untouched
    }

    public function test_switching_back_to_auto_keeps_the_custom_menu_and_deleted_targets_vanish(): void
    {
        $cat = Category::factory()->create(['name' => 'অস্থায়ী']);
        $this->save([['type' => 'category', 'ref' => $cat->id, 'label' => '', 'depth' => 0]]);
        $this->assertSame('অস্থায়ী', app(NavigationService::class)->tree()[0]['label']);

        $cat->delete();
        app(\App\Services\PageCache::class)->flush();
        $this->assertSame([], app(NavigationService::class)->tree()); // dangling item is skipped, no error

        $this->actingAs($this->admin())->put(route('admin.menu.update'), ['menu_mode' => 'auto'])->assertSessionHasNoErrors();
        $this->assertSame(1, MenuItem::count());
        $this->assertSame('auto', app(NavigationService::class)->mode());
    }

    public function test_seed_copies_the_auto_menu_and_the_builder_page_opens(): void
    {
        $a = Category::factory()->create(['name' => 'খেলা']);
        Category::factory()->create(['name' => 'ফুটবল', 'parent_id' => $a->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.menu.seed'))->assertRedirect();
        $this->assertSame(4, MenuItem::count()); // সর্বশেষ, খেলা, ফুটবল, ভিডিও
        $this->assertSame(1, MenuItem::whereNotNull('parent_id')->count());

        $this->get(route('admin.menu.edit'))->assertOk()->assertSee('data-items', false)->assertSee('ফুটবল');
    }

    public function test_menu_is_staff_only(): void
    {
        $reporter = User::factory()->create(['role' => 'reporter']);
        $this->actingAs($reporter)->get(route('admin.menu.edit'))->assertForbidden();
    }

    public function test_menu_cache_survives_the_file_driver(): void
    {
        config(['cache.default' => 'file', 'cache.stores.file.path' => sys_get_temp_dir().'/portal-cache-'.uniqid()]);
        \Illuminate\Support\Facades\Cache::purge('file');
        Category::factory()->create(['name' => 'খেলা']);

        $nav = app(NavigationService::class);
        $nav->tree();
        $this->assertSame('খেলা', $nav->tree()[1]['label']);
    }
}
