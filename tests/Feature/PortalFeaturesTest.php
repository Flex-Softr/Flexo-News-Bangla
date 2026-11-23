<?php

namespace Tests\Feature;

use App\Enums\AdSlot;
use App\Enums\UserRole;
use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use App\Support\VideoUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PortalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);
    }

    public function test_video_url_parser_understands_common_links(): void
    {
        $this->assertSame('M7lc1UVf-VE', VideoUrl::parse('https://www.youtube.com/watch?v=M7lc1UVf-VE')['id']);
        $this->assertSame('M7lc1UVf-VE', VideoUrl::parse('https://youtu.be/M7lc1UVf-VE')['id']);
        $this->assertSame('facebook', VideoUrl::parse('https://www.facebook.com/page/videos/123')['provider']);
        $this->assertNull(VideoUrl::parse('https://evil.example.com/video'));
        $this->assertNull(VideoUrl::parse('javascript:alert(1)'));
    }

    public function test_settings_are_saved_and_used_on_the_public_site(): void
    {
        $this->actingAs($this->admin())->put(route('admin.settings.update'), [
            'site_name' => 'পরীক্ষা পোর্টাল', 'color_primary' => '#112233', 'pagination_mode' => 'numbers',
        ])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('পরীক্ষা পোর্টাল', $html);
        $this->assertStringContainsString('--brand:#112233', $html);
    }

    public function test_settings_reject_bad_colour_and_non_admins(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.settings.update'), ['color_primary' => 'red;}</style>'])
            ->assertSessionHasErrors('color_primary');

        $editor = User::factory()->create(['role' => UserRole::Editor->value, 'is_active' => true]);
        $this->actingAs($editor)->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_logo_upload_is_stored_and_shown(): void
    {
        $this->actingAs($this->admin())->put(route('admin.settings.update'), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 100),
        ])->assertSessionHasNoErrors();

        $path = setting('logo');
        $this->assertNotEmpty($path);
        $this->assertStringContainsString('uploads/'.$path, $this->get('/')->getContent());
        @unlink(public_path('uploads/'.$path));
    }

    public function test_reorder_saves_category_order_and_menu_follows(): void
    {
        $a = Category::factory()->create(['name' => 'প্রথম', 'slug' => 'a']);
        $b = Category::factory()->create(['name' => 'দ্বিতীয়', 'slug' => 'b']);

        $this->actingAs($this->admin())
            ->postJson(route('admin.reorder', 'categories'), ['ids' => [$b->id, $a->id]])->assertOk();

        $this->assertSame(1, $b->fresh()->position);
        $html = $this->get('/')->getContent();
        $this->assertLessThan(strpos($html, 'প্রথম'), strpos($html, 'দ্বিতীয়'));
    }

    public function test_reorder_rejects_unknown_types(): void
    {
        $this->actingAs($this->admin())->postJson(route('admin.reorder', 'users'), ['ids' => [1]])->assertNotFound();
    }

    public function test_video_is_created_and_listed_publicly(): void
    {
        $this->actingAs($this->admin())->post(route('admin.videos.store'), [
            'title' => 'সফল শিক্ষার্থী', 'video_url' => 'https://youtu.be/M7lc1UVf-VE', 'is_published' => 1, 'show_on_home' => 1,
        ])->assertSessionHasNoErrors();

        $video = Video::firstOrFail();
        $this->assertSame('M7lc1UVf-VE', $video->video_id);
        $this->get('/videos')->assertOk()->assertSee('সফল শিক্ষার্থী');
        $this->get('/')->assertOk()->assertSee('সফল শিক্ষার্থী');
        $this->get($video->url)->assertOk()->assertSee('youtube-nocookie.com/embed/M7lc1UVf-VE', false);
    }

    public function test_video_rejects_foreign_sites(): void
    {
        $this->actingAs($this->admin())->post(route('admin.videos.store'), [
            'title' => 'x', 'video_url' => 'https://evil.example.com/v',
        ])->assertSessionHasErrors('video_url');
    }

    public function test_ads_respect_dates_and_slots(): void
    {
        Ad::create(['title' => 'চলমান', 'slot' => AdSlot::Sidebar->value, 'type' => 'code', 'code' => '<b>LIVE-AD</b>', 'is_active' => true]);
        Ad::create(['title' => 'মেয়াদোত্তীর্ণ', 'slot' => AdSlot::Sidebar->value, 'type' => 'code', 'code' => '<b>OLD-AD</b>', 'is_active' => true, 'ends_at' => now()->subDay()]);
        Ad::create(['title' => 'বন্ধ', 'slot' => AdSlot::Sidebar->value, 'type' => 'code', 'code' => '<b>OFF-AD</b>', 'is_active' => false]);
        $cat = Category::factory()->create();
        Article::factory()->create(['category_id' => $cat->id]);

        $html = $this->get('/category/'.$cat->slug)->assertOk()->getContent();
        $this->assertStringContainsString('LIVE-AD', $html);
        $this->assertStringNotContainsString('OLD-AD', $html);
        $this->assertStringNotContainsString('OFF-AD', $html);
    }

    public function test_only_admin_may_save_code_ads(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor->value, 'is_active' => true]);

        $this->actingAs($editor)->post(route('admin.ads.store'), [
            'title' => 'x', 'slot' => 'sidebar', 'type' => 'code', 'code' => '<script>alert(1)</script>',
        ])->assertSessionHasErrors('type');
        $this->assertDatabaseCount('ads', 0);
    }

    public function test_home_layout_updates_design_and_order(): void
    {
        $a = Category::factory()->create(['slug' => 'a']);
        $b = Category::factory()->create(['slug' => 'b']);

        $this->actingAs($this->admin())->put(route('admin.home-layout.update'), ['blocks' => [
            $b->id => ['layout' => 'grid', 'limit' => 4, 'show' => 1],
            $a->id => ['layout' => 'compact', 'limit' => 3],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(1, $b->fresh()->home_position);
        $this->assertSame('grid', $b->fresh()->home_layout->value);
        $this->assertFalse($a->fresh()->show_on_home);
    }

    public function test_category_depth_is_limited_to_two_levels(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'নাতি', 'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_pagination_modes_render_load_more_or_numbers(): void
    {
        $cat = Category::factory()->create();
        Article::factory()->count(6)->create(['category_id' => $cat->id]);
        app(\App\Services\SettingsService::class)->setMany(['per_page_category' => 4, 'pagination_mode' => 'load_more']);

        $this->get('/category/'.$cat->slug)->assertSee('data-more', false)->assertDontSee('pagination__item', false);

        app(\App\Services\SettingsService::class)->setMany(['pagination_mode' => 'numbers']);
        $this->get('/category/'.$cat->slug)->assertSee('pagination__item', false)->assertDontSee('data-more', false);
    }
}
