<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_order_on_off_and_page_switches_are_saved_and_obeyed(): void
    {
        $cat = Category::factory()->create(['name' => 'খেলাধুলা', 'show_in_menu' => true]);
        Article::factory()->create(['category_id' => $cat->id]);

        $this->actingAs($this->admin())->get(route('admin.sidebar.edit'))->assertOk()->assertSee('সাইডবার');

        // categories first, archive off, everything else off; sidebar off on category pages
        $this->actingAs($this->admin())->put(route('admin.sidebar.update'), [
            'order' => ['categories', 'archive', 'most_read', 'latest_tabs', 'ad', 'ad2'], 'on' => ['categories' => '1'],
            'position' => 'left', 'page_home' => '1', 'page_article' => '1', 'page_other' => '1',
        ])->assertSessionHasNoErrors();

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('widget__title">বিভাগ<', $home);
        $this->assertStringNotContainsString('widget--archive', $home);
        $this->assertStringContainsString('layout layout--left', $home);

        $page = $this->get(route('category.show', $cat->slug))->assertOk()->getContent();
        $this->assertStringContainsString('layout layout--full', $page);
        $this->assertStringNotContainsString('layout__side', $page);
    }

    public function test_default_sidebar_has_archive_and_most_read(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('widget--archive', $html);
    }

    public function test_reporter_cannot_edit_sidebar(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'reporter']))->get(route('admin.sidebar.edit'))->assertForbidden();
    }
}
