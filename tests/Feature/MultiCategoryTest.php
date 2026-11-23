<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'title' => 'বহু বিভাগের সংবাদ', 'body' => str_repeat('সংবাদের বিস্তারিত লেখা। ', 5), 'status' => 'published',
        ], $o);
    }

    public function test_extra_categories_are_saved_and_the_story_shows_on_each_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$main, $sports, $world] = Category::factory()->count(3)->create();

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->payload([
            'category_id' => $main->id, 'extra_categories' => [$sports->id, $main->id, $world->id],
        ]))->assertRedirect();

        $article = Article::firstOrFail();
        // the main category is never repeated among the extras
        $this->assertEqualsCanonicalizing([$sports->id, $world->id], $article->categories()->pluck('categories.id')->all());

        foreach ([$main, $sports, $world] as $c) {
            $this->get($c->url)->assertOk()->assertSee('বহু বিভাগের সংবাদ');
        }
        $this->get($article->url)->assertSee('আরও:', false);
    }

    public function test_extras_can_be_changed_and_cleared(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$main, $a, $b] = Category::factory()->count(3)->create();
        $article = Article::factory()->create(['category_id' => $main->id]);
        $article->categories()->sync([$a->id]);

        $this->actingAs($admin)->put(route('admin.articles.update', $article), $this->payload(['category_id' => $main->id, 'extra_categories' => [$b->id]]))->assertRedirect();
        $this->assertSame([$b->id], $article->categories()->pluck('categories.id')->all());

        $this->put(route('admin.articles.update', $article), $this->payload(['category_id' => $main->id]))->assertRedirect();
        $this->assertCount(0, $article->categories()->get());
    }

    public function test_parent_category_page_includes_sub_category_stories(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        Article::factory()->create(['category_id' => $child->id, 'title' => 'সাব-ক্যাটাগরির খবর']);

        $this->get($parent->url)->assertSee('সাব-ক্যাটাগরির খবর')->assertSee($child->name);
    }

    public function test_unknown_extra_category_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $main = Category::factory()->create();
        $this->actingAs($admin)->post(route('admin.articles.store'), $this->payload(['category_id' => $main->id, 'extra_categories' => [9999]]))
            ->assertSessionHasErrors('extra_categories.0');
    }
}
