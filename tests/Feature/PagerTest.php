<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_default_size_and_choices_render(): void
    {
        Article::factory()->count(25)->create();
        $html = $this->actingAs($this->admin())->get(route('admin.articles.index'))->assertOk()->getContent();

        $this->assertStringContainsString('মোট ২৫টি', $html);
        $this->assertStringContainsString('data-pager-select', $html);
        $this->assertStringContainsString('pagination__item', $html); // 25 rows > 20 per page
    }

    public function test_per_page_choice_is_applied_clamped_and_remembered(): void
    {
        Article::factory()->count(30)->create();
        $this->actingAs($this->admin());

        $this->get(route('admin.articles.index', ['per_page' => 50]))->assertSee('১–৩০ / মোট ৩০টি');
        // remembered for the next visit without ?per_page
        $this->get(route('admin.articles.index'))->assertSee('১–৩০ / মোট ৩০টি');

        $this->get(route('admin.articles.index', ['per_page' => 7]))->assertSee('১–৭ / মোট ৩০টি');
        $this->get(route('admin.articles.index', ['per_page' => 1]))->assertSee('১–৫ / মোট ৩০টি');       // min 5
        $this->get(route('admin.articles.index', ['per_page' => 99999]))->assertSee('১–৩০ / মোট ৩০টি');   // max 200
        $this->get(route('admin.articles.index', ['per_page' => 'abc']))->assertOk();
    }

    public function test_filters_survive_in_the_pager_and_users_use_it_too(): void
    {
        Article::factory()->count(12)->create(['title' => 'রাজনীতি খবর']);
        $html = $this->actingAs($this->admin())->get(route('admin.articles.index', ['q' => 'রাজনীতি', 'per_page' => 5]))->getContent();
        $this->assertStringContainsString('name="q" value="রাজনীতি"', $html);
        $this->assertStringContainsString('per_page=5', $html);

        User::factory()->count(8)->create();
        $this->get(route('admin.users.index', ['per_page' => 5]))->assertOk()->assertSee('data-pager', false);
    }

    public function test_many_pages_collapse_to_a_short_window(): void
    {
        Article::factory()->count(60)->create();
        // 60 rows at 5 per page = 12 pages, viewing page 6: 1 2 … 5 [6] 7 … 11 12
        $html = $this->actingAs($this->admin())->get(route('admin.articles.index', ['per_page' => 5, 'page' => 6]))->getContent();
        preg_match_all('/pagination__item[^>]*>([^<]+)</u', $html, $m);
        $items = array_map('trim', $m[1]);
        $this->assertContains('…', $items);
        $this->assertNotContains('৮', $items); // pages 8-10 are folded away
        $this->assertContains('১২', $items);
    }
}
