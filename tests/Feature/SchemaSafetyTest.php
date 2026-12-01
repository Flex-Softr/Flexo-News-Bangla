<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MigrationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_table_shows_friendly_updating_page_not_500(): void
    {
        Schema::drop('videos'); // pretend the database update for newer code was not run

        $this->get('/videos')->assertStatus(503)->assertSee('সাইট আপডেট হচ্ছে')->assertSee('ডাটাবেস আপডেট');
    }

    public function test_admin_sees_pending_update_banner_and_can_run_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertDontSee('ডাটাবেস আপডেট বাকি');

        DB::table('migrations')->where('migration', 'like', '%create_pages_table')->delete();
        Schema::drop('pages');
        $this->assertSame(1, MigrationStatus::pending());

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('ডাটাবেস আপডেট বাকি')->assertSee('ডাটাবেস আপডেট চালান');
        $this->actingAs($admin)->post(route('admin.system.migrate'))->assertRedirect();
        $this->assertSame(0, MigrationStatus::pending());
        $this->assertTrue(Schema::hasTable('pages'));
    }

    public function test_editor_sees_banner_without_button(): void
    {
        DB::table('migrations')->where('migration', 'like', '%create_pages_table')->delete();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get(route('admin.dashboard'))
            ->assertSee('ডাটাবেস আপডেট বাকি')->assertDontSee('ডাটাবেস আপডেট চালান');
    }
}
