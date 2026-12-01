<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_starter_pages_exist_and_show_in_footer(): void
    {
        $this->get('/page/about')->assertOk()->assertSee('আমাদের সম্পর্কে');
        $this->get('/')->assertSee('গোপনীয়তা নীতি')->assertSee(route('page.show', 'terms'), false);
    }

    public function test_hidden_page_is_404_and_not_in_footer(): void
    {
        Page::where('slug', 'terms')->update(['is_published' => false]);
        $this->get('/page/terms')->assertNotFound();
        $this->get('/')->assertDontSee('শর্তাবলি');
    }

    public function test_admin_creates_page_with_bangla_slug_and_body_is_sanitised(): void
    {
        $this->actingAs($this->admin())->post(route('admin.pages.store'), [
            'title' => 'বিজ্ঞাপন নীতি', 'slug' => '',
            'body' => '<p>হ্যালো</p><script>alert(1)</script>', 'is_published' => 1, 'show_in_footer' => 1,
        ])->assertRedirect(route('admin.pages.index'));

        $page = Page::where('title', 'বিজ্ঞাপন নীতি')->firstOrFail();
        $this->assertSame('বিজ্ঞাপন-নীতি', $page->slug);
        $this->assertStringNotContainsString('<script', $page->body);
        $this->get($page->url)->assertOk()->assertSee('হ্যালো');
    }

    public function test_duplicate_slug_is_rejected_and_update_keeps_own_slug(): void
    {
        $admin = $this->admin();
        $about = Page::where('slug', 'about')->first();
        $this->actingAs($admin)->post(route('admin.pages.store'), ['title' => 'x', 'slug' => 'about', 'body' => '<p>abcdef</p>'])
            ->assertSessionHasErrors('slug');
        $this->actingAs($admin)->put(route('admin.pages.update', $about), ['title' => 'নতুন নাম', 'slug' => 'about', 'body' => '<p>abcdef</p>', 'is_published' => 1])
            ->assertRedirect(route('admin.pages.index'));
        $this->assertSame('নতুন নাম', $about->fresh()->title);
    }

    public function test_reporter_cannot_manage_pages_and_page_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'reporter']))->get(route('admin.pages.index'))->assertForbidden();
        $about = Page::where('slug', 'about')->first();
        $this->actingAs($this->admin())->delete(route('admin.pages.destroy', $about))->assertRedirect();
        $this->assertDatabaseMissing('pages', ['slug' => 'about']);
    }
}
