<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsroomAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporter_cannot_manage_categories_or_users(): void
    {
        $reporter = User::factory()->reporter()->create();

        $this->actingAs($reporter)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($reporter)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_editor_can_manage_categories_but_not_users(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.categories.store'), ['name' => 'স্বাস্থ্য'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'স্বাস্থ্য', 'slug' => 'স্বাস্থ্য']);
        $this->actingAs($editor)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_category_with_articles_cannot_be_deleted(): void
    {
        $editor = User::factory()->editor()->create();
        $category = Category::factory()->create();
        Article::factory()->create(['category_id' => $category->id]);

        $this->actingAs($editor)->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('category');
        $this->assertModelExists($category);
    }

    public function test_admin_creates_staff_with_hashed_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'নতুন রিপোর্টার', 'email' => 'new@example.com', 'username' => 'new.reporter', 'role' => 'reporter',
            'password' => 'a-very-long-pass', 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame(UserRole::Reporter, $user->role);
        $this->assertNotSame('a-very-long-pass', $user->password);
    }

    public function test_short_password_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'X', 'email' => 'x@example.com', 'role' => 'reporter', 'password' => 'short',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_cannot_demote_or_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'reporter',
        ]);
        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');
        $this->assertModelExists($admin);
    }

    public function test_user_with_articles_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $author = User::factory()->create();
        Article::factory()->create(['user_id' => $author->id]);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $author))->assertSessionHasErrors('user');
        $this->assertModelExists($author);
    }

    public function test_dashboard_and_preview_render(): void
    {
        $editor = User::factory()->editor()->create();
        $draft = Article::factory()->draft()->create();

        $this->actingAs($editor)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($editor)->get(route('admin.articles.preview', $draft))
            ->assertOk()->assertSee('প্রিভিউ মোড')->assertSee('noindex', false);
    }

    public function test_seeders_are_idempotent(): void
    {
        config(['portal.admin.password' => 'seeded-password-1']);

        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('categories', 13);
        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_every_admin_screen_renders(): void
    {
        $admin = User::factory()->admin()->create();
        $article = Article::factory()->draft()->create();
        $category = Category::factory()->create();
        $this->actingAs($admin);

        foreach ([
            route('admin.articles.index'),
            route('admin.articles.create'),
            route('admin.articles.edit', $article),
            route('admin.categories.index'),
            route('admin.categories.edit', $category),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', $admin),
            route('admin.password.edit'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_sidebar_only_lists_pages_the_role_may_open(): void
    {
        $reporter = $this->actingAs(User::factory()->reporter()->create())->get(route('admin.dashboard'));
        $reporter->assertOk()->assertSee(route('admin.articles.index'), false)->assertSee(route('admin.password.edit'), false);
        $reporter->assertDontSee(route('admin.settings.edit'), false)->assertDontSee(route('admin.users.index'), false)->assertDontSee(route('admin.system'), false);

        $admin = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));
        $admin->assertSee(route('admin.settings.edit'), false)->assertSee(route('admin.users.index'), false)->assertSee(route('admin.system'), false);
        $admin->assertSee('id="sidebar-toggle"', false)->assertSee('data-group="design"', false);
    }
}
