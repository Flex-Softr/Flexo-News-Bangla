<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CachePruner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/cache-'.bin2hex(random_bytes(4));
        mkdir($this->dir.'/ab/cd', 0777, true);
        config(['cache.default' => 'file', 'cache.stores.file.path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/{*/*/*,*/*,*,.pruned}', GLOB_BRACE) ?: [] as $f) {
            is_file($f) ? @unlink($f) : @rmdir($f);
        }
        @rmdir($this->dir.'/ab/cd');
        @rmdir($this->dir.'/ab');
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_pruner_removes_only_expired_cache_files(): void
    {
        file_put_contents($this->dir.'/ab/cd/old', (time() - 100).'s:1:"x";');
        file_put_contents($this->dir.'/ab/cd/live', (time() + 3600).'s:1:"x";');
        file_put_contents($this->dir.'/ab/cd/forever', '9999999999s:1:"x";');

        $removed = app(CachePruner::class)->prune();

        $this->assertSame(1, $removed);
        $this->assertFileDoesNotExist($this->dir.'/ab/cd/old');
        $this->assertFileExists($this->dir.'/ab/cd/live');
        $this->assertFileExists($this->dir.'/ab/cd/forever');
    }

    public function test_automatic_sweep_runs_at_most_once_per_interval(): void
    {
        file_put_contents($this->dir.'/ab/cd/old1', (time() - 100).'s:1:"x";');
        $this->assertSame(1, app(CachePruner::class)->pruneIfDue());

        file_put_contents($this->dir.'/ab/cd/old2', (time() - 100).'s:1:"x";');
        $this->assertSame(0, app(CachePruner::class)->pruneIfDue());   // too soon
        $this->assertFileExists($this->dir.'/ab/cd/old2');
    }

    public function test_pruner_does_nothing_for_non_file_cache_stores(): void
    {
        config(['cache.default' => 'array']);

        $this->assertSame(0, app(CachePruner::class)->prune());
    }

    public function test_optimize_button_is_admin_only_and_safe_in_tests(): void
    {
        $this->actingAs(User::factory()->reporter()->create())->post(route('admin.system.optimize'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.system.optimize'))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertFileDoesNotExist(base_path('bootstrap/cache/config.php'));   // tests never cache config
    }
}
