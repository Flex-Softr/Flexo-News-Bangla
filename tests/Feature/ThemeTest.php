<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    /** a complete, valid theme form */
    public static function payload(array $o = []): array
    {
        return $o + [
            'header_style' => 'classic', 'header_logo_height' => 64, 'nav_size' => 'md', 'nav_align' => 'start',
            'theme_width' => '1240', 'theme_radius' => '4',
            'color_primary' => '#c8102e', 'color_header' => '#b3171f', 'color_link_hover' => '#c8102e',
            'header_sticky' => 1, 'header_show_ad' => 1, 'header_show_date' => 1, 'header_show_tagline' => 1,
            'header_show_social' => 1, 'header_show_search' => 1, 'header_show_home' => 1,
        ];
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_only_admins_see_and_save_the_theme_page(): void
    {
        $this->actingAs(User::factory()->editor()->create())->get(route('admin.theme.edit'))->assertForbidden();
        $this->actingAs(User::factory()->editor()->create())->put(route('admin.theme.update'), self::payload())->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.theme.edit'))->assertOk()->assertSee('হেডারের ডিজাইন')->assertSee('name="header_style"', false);
    }

    public function test_every_header_design_renders_on_home_and_article_pages(): void
    {
        $article = Article::factory()->create(['status' => 'published', 'published_at' => now()->subHour()]);
        $admin = $this->admin();

        foreach (['classic', 'centered', 'compact', 'dark', 'brand', 'magazine'] as $style) {
            $this->actingAs($admin)->put(route('admin.theme.update'), self::payload(['header_style' => $style]))->assertSessionHasNoErrors();
            auth()->logout();

            $this->get('/')->assertOk()->assertSee("hdr--$style", false)->assertSee('data-drawer-open', false)->assertSee('class="navbar"', false);
            $this->get($article->url)->assertOk()->assertSee("hdr--$style", false);
        }
    }

    public function test_options_change_the_public_markup(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.theme.update'), self::payload([
            'header_style' => 'magazine', 'header_sticky' => 0, 'header_show_search' => 0, 'header_show_home' => 0, 'header_show_date' => 0,
            'nav_align' => 'center', 'header_logo_height' => 90, 'theme_width' => '1400', 'theme_radius' => '14',
        ]));
        unset($_SERVER['x']);
        auth()->logout();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('hdr--sticky', $html);
        $this->assertStringNotContainsString('data-search-toggle', $html);
        $this->assertStringNotContainsString('nav__home', $html);
        $this->assertStringContainsString('nav--center', $html);
        $this->assertStringContainsString('--logo-h:90px', $html);
        $this->assertStringContainsString('--wrap:1400px', $html);
        $this->assertStringContainsString('--radius:14px', $html);
    }

    public function test_own_header_colours_are_applied_and_blank_means_design_default(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.theme.update'), self::payload(['theme_header_bg' => '#112233', 'theme_nav_bg' => '#445566']));
        auth()->logout();
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('.site-header.hdr{--hdr-bg:#112233;--nav-bg:#445566}', $html);

        $this->actingAs($admin)->put(route('admin.theme.update'), self::payload()); // boxes unchecked -> not sent
        auth()->logout();
        $this->assertStringNotContainsString('.site-header.hdr{', $this->get('/')->getContent());
    }

    public function test_bad_values_are_rejected(): void
    {
        $admin = $this->admin();
        foreach ([['header_style' => 'evil'], ['header_logo_height' => 500], ['theme_width' => '9999'], ['theme_radius' => 'x'],
            ['theme_header_bg' => 'red'], ['nav_align' => 'up'], ['color_header' => '#12']] as $bad) {
            $this->actingAs($admin)->put(route('admin.theme.update'), self::payload($bad))->assertSessionHasErrors(array_key_first($bad));
        }
    }

    public function test_dark_header_uses_the_light_logo_when_set(): void
    {
        $admin = $this->admin();
        app(\App\Services\SettingsService::class)->setMany(['logo' => 'branding/dark-on-light.webp', 'logo_dark' => 'branding/white.webp']);

        $this->actingAs($admin)->put(route('admin.theme.update'), self::payload(['header_style' => 'dark']));
        auth()->logout();
        $header = explode('</header>', $this->get('/')->getContent())[0];
        $this->assertStringContainsString('white.webp', $header);

        $this->actingAs($admin)->put(route('admin.theme.update'), self::payload(['header_style' => 'classic']));
        auth()->logout();
        $header = explode('</header>', $this->get('/')->getContent())[0];
        $this->assertStringContainsString('dark-on-light.webp', $header);
        $this->assertStringNotContainsString('white.webp', $header);
    }
}
