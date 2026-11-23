<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkArticleTest extends TestCase
{
    use RefreshDatabase;

    private function desk(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_news_desk_can_publish_draft_and_delete_in_bulk(): void
    {
        $a = Article::factory()->count(3)->create(['status' => 'draft', 'published_at' => null]);
        $ids = $a->pluck('id')->all();

        $this->actingAs($this->desk())->post(route('admin.articles.bulk'), ['action' => 'publish', 'ids' => $ids])->assertRedirect();
        $this->assertSame(3, Article::where('status', 'published')->whereNotNull('published_at')->count());

        $this->actingAs($this->desk())->post(route('admin.articles.bulk'), ['action' => 'draft', 'ids' => $ids]);
        $this->assertSame(3, Article::where('status', 'draft')->count());

        $this->actingAs($this->desk())->post(route('admin.articles.bulk'), ['action' => 'delete', 'ids' => $ids]);
        $this->assertSame(0, Article::count());
    }

    public function test_reporters_cannot_use_bulk_actions(): void
    {
        $article = Article::factory()->create();
        $reporter = User::factory()->create(['role' => 'reporter']);

        $this->actingAs($reporter)->post(route('admin.articles.bulk'), ['action' => 'delete', 'ids' => [$article->id]])->assertForbidden();
        $this->assertSame(1, Article::count());
    }

    public function test_bulk_rejects_bad_input_and_list_shows_checkboxes_for_desk_only(): void
    {
        $this->actingAs($this->desk())->post(route('admin.articles.bulk'), ['action' => 'nuke', 'ids' => [1]])->assertSessionHasErrors('action');
        Article::factory()->create();
        $this->actingAs($this->desk())->get(route('admin.articles.index'))->assertSee('data-bulk-row', false);
        $this->actingAs(User::factory()->create(['role' => 'reporter']))->get(route('admin.articles.index'))->assertDontSee('data-bulk-row', false);
    }
}
