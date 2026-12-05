<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_secrets_are_stored_encrypted_and_read_back_in_clear(): void
    {
        app(SettingsService::class)->setMany(['mail_password' => 'SuperSecret123', 'site_name' => 'টেস্ট']);

        $raw = Setting::query()->where('key', 'mail_password')->value('value');
        $this->assertStringStartsWith('enc:', $raw);
        $this->assertStringNotContainsString('SuperSecret123', $raw);
        $this->assertSame('SuperSecret123', setting('mail_password'));
        $this->assertSame('টেস্ট', Setting::query()->where('key', 'site_name')->value('value'));
    }

    public function test_old_plain_text_secrets_are_encrypted_by_the_migration(): void
    {
        Setting::query()->create(['key' => 'mail_password', 'value' => 'plain-old']);
        (require database_path('migrations/2026_12_07_000001_encrypt_stored_secrets.php'))->up();

        $this->assertStringStartsWith('enc:', Setting::query()->where('key', 'mail_password')->value('value'));
        $this->assertSame('plain-old', setting('mail_password'));
    }

    public function test_security_headers_on_public_and_admin_pages(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("frame-ancestors 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertNull($r->headers->get('X-Powered-By'));

        $login = $this->get('/admin/login');
        $this->assertStringContainsString('no-store', $login->headers->get('Cache-Control'));
    }

    public function test_custom_menu_sites_go_back_to_the_standard_menu(): void
    {
        app(SettingsService::class)->setMany(['menu_mode' => 'custom']);
        (require database_path('migrations/2026_12_07_000003_menu_back_to_auto.php'))->up();
        $this->assertSame('auto', setting('menu_mode'));
    }

    public function test_main_image_chosen_before_a_failed_save_is_still_shown(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $media = \App\Models\Media::query()->create(['path' => 'media/x.jpg', 'thumb_path' => 'media/x-t.jpg', 'original_name' => 'x.jpg', 'mime' => 'image/jpeg', 'size' => 1, 'width' => 1, 'height' => 1]);
        $this->actingAs($admin)->from(route('admin.articles.create'))
            ->post(route('admin.articles.store'), ['title' => '', 'image_media' => $media->id]);
        $this->actingAs($admin)->get(route('admin.articles.create'))->assertSee('data-old-id="'.$media->id.'"', false);
    }

    public function test_date_range_filters_work_on_analytics_articles_and_inbox(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $this->get(route('admin.analytics', ['from' => '2026-11-01', 'to' => '2026-11-10']))->assertOk()->assertSee('১০ দিন');
        $this->get(route('admin.analytics', ['from' => '2026-11-10', 'to' => '2026-11-01']))->assertOk()->assertSee('১০ দিন'); // reversed -> swapped
        $this->get(route('admin.analytics', ['range' => 30]))->assertOk();
        $this->get(route('admin.articles.index', ['from' => '2020-01-01', 'to' => '2020-01-31']))->assertOk();
        $this->get(route('admin.inbox.index', ['from' => '2020-01-01', 'to' => '2020-01-31']))->assertOk();
        $this->get(route('admin.media.index', ['from' => '2020-01-01', 'to' => 'garbage']), ['Accept' => 'application/json'])->assertOk();
        $this->get(route('archive', ['date_from' => '2026-12-01']))->assertOk()->assertSee('data-preset="7"', false);
    }
}
