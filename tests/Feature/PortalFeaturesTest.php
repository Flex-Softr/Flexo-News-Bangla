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
            'site_name' => 'পরীক্ষা পোর্টাল', 'pagination_mode' => 'numbers',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->put(route('admin.theme.update'), ThemeTest::payload(['color_primary' => '#112233']))->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('পরীক্ষা পোর্টাল', $html);
        $this->assertStringContainsString('--brand:#112233', $html);
    }

    public function test_settings_reject_bad_colour_and_non_admins(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.theme.update'), ThemeTest::payload(['color_primary' => 'red;}</style>']))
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

    public function test_article_page_has_card_download_and_share_options(): void
    {
        $article = Article::factory()->create(['title' => 'ফটো কার্ড পরীক্ষা']);

        $html = $this->get($article->url)->assertOk()->getContent();
        $this->assertStringContainsString('data-card-download', $html);
        $this->assertStringContainsString('facebook.com/sharer', $html);
        $this->assertStringContainsString('data-copy', $html);
        $this->assertStringNotContainsString('/admin/articles/', $html); // readers never get the staff upload URL
    }

    public function test_card_upload_becomes_the_share_image_and_goes_stale_on_edit(): void
    {
        $article = Article::factory()->create();
        $admin = $this->admin();
        $img = imagecreatetruecolor(1200, 630);
        $path = tempnam(sys_get_temp_dir(), 'c').'.jpg';
        imagejpeg($img, $path);

        $this->actingAs($admin)->post(route('admin.articles.card', $article), [
            'card' => new UploadedFile($path, 'card.jpg', 'image/jpeg', null, true),
        ])->assertOk();

        $article->refresh();
        $this->assertFalse($article->cardIsStale());
        $this->assertStringContainsString('og:image" content="'.upload_url($article->card_path), $this->get($article->url)->getContent());

        // editing the article invalidates the card, falls back to the normal photo
        $this->travel(5)->seconds();
        $article->forceFill(['title' => 'বদলানো শিরোনাম'])->save();
        $this->assertTrue($article->fresh()->cardIsStale());
        $this->assertStringNotContainsString('uploads/cards/', $this->get($article->fresh()->url)->getContent());
        @unlink(public_path('uploads/cards/'.$article->id.'.jpg'));
    }

    public function test_card_upload_rejects_non_images_and_outsiders(): void
    {
        $article = Article::factory()->create();
        $reporter = User::factory()->create(['role' => UserRole::Reporter->value, 'is_active' => true]);

        $this->actingAs($reporter)->post(route('admin.articles.card', $article), [
            'card' => UploadedFile::fake()->image('c.jpg'),
        ])->assertForbidden();

        $this->actingAs($this->admin())->postJson(route('admin.articles.card', $article), [
            'card' => UploadedFile::fake()->create('x.php', 5, 'text/x-php'),
        ])->assertStatus(422);
    }

    public function test_font_roles_reach_the_public_css_and_saving_settings_keeps_card_choices(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.photocard.update'), [
            'card_template' => 'mono', 'card_size' => 'portrait', 'card_font' => 'solaiman-lipi', 'card_cta' => 'বিস্তারিত কমেন্টে',
        ])->assertSessionHasNoErrors();

        // the normal settings form must NOT wipe the card choices
        $this->actingAs($admin)->put(route('admin.settings.update'), ['site_name' => 'টেস্ট', 'font_heading' => 'hind-siliguri', 'font_body' => 'kalpurush', 'font_secondary' => 'noto-sans'])
            ->assertSessionHasNoErrors();
        $this->assertSame('mono', setting('card_template'));

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('--font-head:"Hind Siliguri"', $html);
        $this->assertStringContainsString('--font:"Kalpurush"', $html);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['font_body' => 'no-such-font'])->assertSessionHasErrors('font_body');
    }

    public function test_admin_can_upload_and_delete_a_font_but_not_while_it_is_in_use(): void
    {
        $admin = $this->admin();
        $ttf = tempnam(sys_get_temp_dir(), 'f');
        file_put_contents($ttf, "\x00\x01\x00\x00".str_repeat('a', 200));

        $this->actingAs($admin)->post(route('admin.fonts.store'), [
            'name' => 'লি স্বাধীনতা', 'file' => new UploadedFile($ttf, 'x.ttf', 'application/octet-stream', null, true),
        ])->assertSessionHasNoErrors();
        $font = \App\Models\CustomFont::firstOrFail();
        $this->assertTrue(app(\App\Services\FontService::class)->exists($font->key()));
        $this->assertStringContainsString('@font-face', $this->get('/')->getContent());

        $this->actingAs($admin)->put(route('admin.photocard.update'), ['card_template' => 'classic', 'card_size' => 'square', 'card_font' => $font->key()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('admin.fonts.destroy', $font))->assertSessionHasErrors('font');

        $this->actingAs($admin)->put(route('admin.photocard.update'), ['card_template' => 'classic', 'card_size' => 'square', 'card_font' => 'noto-sans']);
        $this->actingAs($admin)->delete(route('admin.fonts.destroy', $font))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('custom_fonts', 0);
        @unlink($ttf);
    }

    public function test_font_upload_rejects_fake_fonts_and_non_admins(): void
    {
        $fake = UploadedFile::fake()->createWithContent('evil.ttf', '<?php echo 1;');
        $this->actingAs($this->admin())->post(route('admin.fonts.store'), ['name' => 'x', 'file' => $fake])->assertSessionHasErrors('file');

        $editor = User::factory()->create(['role' => UserRole::Editor->value, 'is_active' => true]);
        $this->actingAs($editor)->get(route('admin.fonts.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.photocard.edit'))->assertForbidden();
    }

    public function test_changing_the_card_design_makes_stored_cards_stale(): void
    {
        $article = Article::factory()->create();
        Article::query()->whereKey($article->id)->toBase()->update(['card_path' => 'cards/x.jpg', 'card_for' => $article->updated_at->format('Y-m-d H:i:s')]);
        $this->assertFalse($article->fresh()->cardIsStale());

        $this->actingAs($this->admin())->put(route('admin.photocard.update'), ['card_template' => 'quote', 'card_size' => 'square', 'card_font' => 'noto-sans']);
        $this->assertTrue($article->fresh()->cardIsStale());
        $this->actingAs($this->admin())->get(route('admin.photocard.edit'))->assertOk()->assertSee('data-template="overlay"', false);
    }

    public function test_crimson_card_can_be_chosen_and_gets_full_date_and_socials(): void
    {
        $this->actingAs($this->admin())->put(route('admin.photocard.update'), ['card_template' => 'crimson', 'card_size' => 'square', 'card_font' => 'noto-sans'])
            ->assertSessionHasNoErrors();
        $this->assertSame('crimson', setting('card_template'));

        $article = Article::factory()->create(['published_at' => '2026-11-30 10:00:00']);
        Article::query()->whereKey($article->id)->toBase()->update(['card_path' => 'cards/x.jpg', 'card_for' => $article->updated_at->format('Y-m-d H:i:s')]);
        $this->actingAs($this->admin())->put(route('admin.settings.update'), ['social_facebook' => 'https://facebook.com/x', 'social_x' => ''])->assertSessionHasNoErrors();

        $card = $article->fresh()->cardData();
        $this->assertSame('সোমবার, ৩০ নভেম্বর ২০২৬', $card['dateFull']);
        $this->assertSame(['facebook'], $card['socials']);
        $this->assertTrue($article->fresh()->cardIsStale(), 'a new social link changes the crimson card, so stored cards must be redrawn');
    }

    public function test_events_are_counted_per_day_and_unknown_types_are_ignored(): void
    {
        $article = Article::factory()->create();
        $before = (int) $article->views_count;
        $draft = Article::factory()->create(['status' => 'draft', 'published_at' => null]);

        $this->post(route('article.hit', $article))->assertNoContent();
        $this->post(route('article.hit', $article))->assertNoContent();
        $this->post(route('article.hit', [$article, 'card']))->assertNoContent();
        $this->post(route('article.hit', [$article, 'share']))->assertNoContent();
        $this->post('/hit/'.$article->id.'/hack')->assertNotFound();
        $this->post(route('article.hit', [$draft, 'card']))->assertNoContent();

        $row = \DB::table('article_stats')->where('article_id', $article->id)->first();
        $this->assertSame([2, 1, 1], [(int) $row->views, (int) $row->card_downloads, (int) $row->shares]);
        $this->assertSame($before + 2, (int) $article->fresh()->views_count);
        $this->assertSame(0, \DB::table('article_stats')->where('article_id', $draft->id)->count());
    }

    public function test_analytics_page_shows_counts_to_newsdesk_only(): void
    {
        $article = Article::factory()->create(['title' => 'সর্বাধিক পঠিত পরীক্ষা']);
        $this->post(route('article.hit', $article));

        $this->actingAs($this->admin())->get(route('admin.analytics', ['range' => 30]))
            ->assertOk()->assertSee('সর্বাধিক পঠিত পরীক্ষা')->assertSee('অ্যানালিটিক্স');

        $reporter = User::factory()->create(['role' => UserRole::Reporter->value, 'is_active' => true]);
        $this->actingAs($reporter)->get(route('admin.analytics'))->assertForbidden();
    }

    public function test_search_console_ga4_and_robots(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.settings.update'), ['ga_id' => 'G-ABCD1234', 'gsc_verify' => 'abcdefghijklmnopqrstuvwxyz123456'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.settings.update'), ['ga_id' => 'UA-bad'])->assertSessionHasErrors('ga_id');

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('google-site-verification" content="abcdefghijklmnopqrstuvwxyz123456', $html);
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=G-ABCD1234', $html);

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Sitemap: '.url('/sitemap-news.xml'), $robots);
        $this->assertStringNotContainsString('example.com', $robots);
    }

    public function test_push_is_sent_once_on_publish_and_key_survives_empty_saves(): void
    {
        \Illuminate\Support\Facades\Http::fake(['api.onesignal.com/*' => \Illuminate\Support\Facades\Http::response(['id' => 'x'], 200)]);
        $this->withoutDefer();
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'push_enabled' => '1', 'onesignal_app_id' => '12345678-aaaa-bbbb-cccc-1234567890ab', 'onesignal_api_key' => 'secret-key-1',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.settings.update'), ['push_enabled' => '1', 'onesignal_app_id' => '12345678-aaaa-bbbb-cccc-1234567890ab', 'onesignal_api_key' => ''])->assertSessionHasNoErrors();
        $this->assertSame('secret-key-1', setting('onesignal_api_key'));
        $this->assertStringContainsString('OneSignalSDK.page.js', $this->get('/')->getContent());

        $article = Article::factory()->create();
        $payload = fn () => [
            'title' => 'পুশ পরীক্ষা', 'category_id' => $article->category_id, 'body' => str_repeat('লেখা ', 20),
            'status' => 'published', 'send_push' => '1',
        ];
        $this->actingAs($admin)->put(route('admin.articles.update', $article), $payload())->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.articles.update', $article), $payload());

        \Illuminate\Support\Facades\Http::assertSentCount(1);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Key secret-key-1') && str_contains($r['contents']['en'], 'পুশ পরীক্ষা'));
        $this->assertNotNull($article->fresh()->push_sent_at);
    }
}
