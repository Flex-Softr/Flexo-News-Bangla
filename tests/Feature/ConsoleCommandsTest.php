<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsoleCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_flush_command_invalidates_cached_pages(): void
    {
        Article::factory()->create();
        $this->get('/')->assertHeader('X-Page-Cache', 'MISS');
        $this->get('/')->assertHeader('X-Page-Cache', 'HIT');

        $this->artisan('portal:flush')->assertSuccessful();

        $this->get('/')->assertHeader('X-Page-Cache', 'MISS');
    }

    public function test_doctor_runs_and_reports(): void
    {
        // In the test environment some checks (e.g. no admin yet) legitimately fail;
        // we only assert the command executes and prints its report.
        $this->artisan('portal:doctor')->expectsOutputToContain('health check');
    }
}
