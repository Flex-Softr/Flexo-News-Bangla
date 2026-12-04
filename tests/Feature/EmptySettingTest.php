<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmptySettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_text_setting_emptied_by_the_owner_stays_empty_but_others_keep_defaults(): void
    {
        $this->assertSame('বাংলা নিউজ', setting('site_name'));

        app(SettingsService::class)->setMany(['site_tagline' => null, 'site_name' => 'আমার সাইট', 'items_per_page' => null]);
        $this->assertSame('', setting('site_tagline'));
        $this->assertSame('আমার সাইট', setting('site_name'));
    }

    public function test_settings_form_saves_blank_tagline_as_blank(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('admin.settings.update'), ['site_name' => 'টেস্ট', 'site_tagline' => '', 'site_description' => ''])->assertSessionHasNoErrors();
        $this->assertSame('', setting('site_tagline'));
        $this->assertSame('', setting('site_description'));
    }

    public function test_default_menu_migration_orders_categories_and_nests_higher_education(): void
    {
        \App\Models\Category::factory()->create(['name' => 'পুরনো']);
        $migration = require database_path('migrations/2026_12_06_000001_set_default_news_menu.php');
        $migration->up();
        $migration->up(); // safe to run twice

        $tree = app(\App\Services\NavigationService::class)->tree();
        $this->assertSame(['সর্বশেষ', 'জাতীয়', 'সাফল্যের গল্প', 'উদ্যোক্তা', 'শিক্ষা', 'চাকুরি', 'স্বাস্থ্য', 'খেলা', 'বিনোদন', 'মতামত', 'ভিডিও'], array_column($tree, 'label'));
        $this->assertSame('উচ্চশিক্ষা', $tree[4]['children'][0]['label']);
        $this->assertDatabaseHas('categories', ['name' => 'পুরনো', 'show_in_menu' => false]);
        $this->get('/latest')->assertOk();
    }

    public function test_bangla_calendar_dates(): void
    {
        $f = fn (string $d) => \App\Support\Bangla::banglaDate(\Illuminate\Support\Carbon::parse($d));
        $this->assertSame('২০ অগ্রহায়ণ ১৪৩৩ বঙ্গাব্দ', $f('2026-12-04'));
        $this->assertSame('১ বৈশাখ ১৪৩৩ বঙ্গাব্দ', $f('2026-04-14'));
        $this->assertSame('৩০ চৈত্র ১৪৩২ বঙ্গাব্দ', $f('2026-04-13'));
        $this->assertSame('৩১ ফাল্গুন ১৪৩০ বঙ্গাব্দ', $f('2024-03-14'));
        $this->assertSame('১ চৈত্র ১৪৩০ বঙ্গাব্দ', $f('2024-03-15'));
        $this->assertSame('১৪ মাঘ ১৪৩২ বঙ্গাব্দ', $f('2026-01-27'));
    }

    public function test_header_has_archive_button_and_instagram_in_order(): void
    {
        app(SettingsService::class)->setMany([
            'social_facebook' => 'https://facebook.com/x', 'social_instagram' => 'https://instagram.com/x',
            'social_youtube' => 'https://youtube.com/x', 'header_show_social' => true,
        ]);
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('hdr__archive', $html);
        $this->assertStringContainsString('আর্কাইভ', $html);
        $this->assertTrue(strpos($html, 'aria-label="Facebook"') < strpos($html, 'aria-label="Instagram"'));
        $this->assertTrue(strpos($html, 'aria-label="Instagram"') < strpos($html, 'aria-label="YouTube"'));
    }
}
