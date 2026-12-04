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
}
