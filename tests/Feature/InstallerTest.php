<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Installer;
use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/install-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        config([
            'portal.installed_override' => false,
            'portal.install_lock' => $this->dir.'/installed',
            'portal.install_sqlite' => $this->dir.'/db.sqlite',
        ]);
        $this->app->useEnvironmentPath($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/{*,.env}', GLOB_BRACE));
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function form(array $over = []): array
    {
        return $over + [
            'db_driver' => 'sqlite', 'site_name' => 'আমার পোর্টাল', 'site_tagline' => 'সফল মানুষের গল্প', 'site_url' => 'https://news.example.org',
            'admin_name' => 'মালিক', 'admin_email' => 'owner@example.org', 'admin_password' => 'a-strong-pass-1', 'admin_password_confirmation' => 'a-strong-pass-1',
        ];
    }

    public function test_every_page_leads_to_the_installer_until_setup_is_done(): void
    {
        $this->get('/')->assertRedirect('/install');
        $this->get('/admin/login')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('সাইট সেটআপ')->assertSee('✓', false);
    }

    public function test_installer_is_closed_once_installed(): void
    {
        config(['portal.installed_override' => true]);
        $this->get('/install')->assertNotFound();
        $this->post('/install', $this->form())->assertNotFound();
    }

    public function test_validation_errors_are_shown_in_bangla_without_touching_anything(): void
    {
        $this->post('/install', $this->form(['admin_password' => 'short', 'admin_password_confirmation' => 'short']))
            ->assertStatus(422)->assertSee('অন্তত ১০ অক্ষরের');
        $this->assertFileDoesNotExist($this->dir.'/.env');
        $this->assertFileDoesNotExist($this->dir.'/installed');
    }

    public function test_wrong_database_details_give_a_friendly_message(): void
    {
        $this->postJson('/install/test-db', ['db_driver' => 'mysql', 'db_host' => '127.0.0.1', 'db_port' => 1, 'db_name' => 'x', 'db_user' => 'x'])
            ->assertStatus(422)->assertJsonPath('ok', false);
    }

    public function test_full_install_creates_admin_env_and_lock(): void
    {
        $this->post('/install', $this->form(['demo' => '1']))->assertOk()->assertSee('সেটআপ সম্পন্ন');

        $env = file_get_contents($this->dir.'/.env');
        $this->assertMatchesRegularExpression('/^APP_KEY="base64:.{40,}"$/m', $env);
        $this->assertStringContainsString('APP_URL="https://news.example.org"', $env);
        $this->assertStringContainsString('DB_CONNECTION="sqlite"', $env);
        $this->assertStringNotContainsString('a-strong-pass-1', $env);   // password is never written to a text file
        $this->assertFileExists($this->dir.'/installed');

        $admin = \DB::connection('install')->table('users')->where('email', 'owner@example.org')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(\Hash::check('a-strong-pass-1', $admin->password));
        $this->assertSame('admin', $admin->role);
        $this->assertGreaterThan(5, \DB::connection('install')->table('categories')->count());
        $this->assertGreaterThan(10, \DB::connection('install')->table('articles')->count());   // demo content ticked
        $this->assertSame('আমার পোর্টাল', \DB::connection('install')->table('settings')->where('key', 'site_name')->value('value'));
    }

    /**
     * Regression: on a real server (no .env yet) the app boots with cache store "database" bound to
     * the default SQLite file, which does not exist. The installer must not cache through it.
     */
    public function test_install_works_when_the_booted_cache_store_points_at_a_missing_database(): void
    {
        config([
            'database.connections.broken' => ['driver' => 'sqlite', 'database' => $this->dir.'/does-not-exist.sqlite', 'prefix' => '', 'foreign_key_constraints' => true],
            'cache.stores.database.connection' => 'broken',
            'cache.default' => 'database',
        ]);
        \Cache::forgetDriver('database');
        \Cache::store('database');   // the store is already built (and bound to the broken connection) before install starts

        $this->post('/install', $this->form(['demo' => '1']))->assertOk()->assertSee('সেটআপ সম্পন্ন');
        $this->assertFileExists($this->dir.'/installed');
    }

    public function test_a_database_that_already_has_tables_is_refused(): void
    {
        $this->post('/install', $this->form())->assertOk();
        unlink($this->dir.'/installed');
        unlink($this->dir.'/.env');

        $this->post('/install', $this->form())->assertStatus(422)->assertSee('ফাঁকা ডাটাবেস');
    }

    public function test_env_values_with_special_characters_survive_a_round_trip(): void
    {
        foreach (['p@ss w0rd#1', 'a"b\'c$d\\e', '$HOME{x}', 'plain'] as $secret) {
            $parsed = Dotenv::parse('K='.Installer::quoteEnv($secret));
            $this->assertSame($secret, $parsed['K'], $secret);
        }
    }

    public function test_system_page_is_admin_only_and_runs_updates(): void
    {
        config(['portal.installed_override' => null]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);

        $this->actingAs($editor)->get(route('admin.system'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.system'))->assertOk()->assertSee('পোর্টাল ভার্সন');
        $this->actingAs($admin)->post(route('admin.system.migrate'))->assertSessionHas('success');
    }
}
