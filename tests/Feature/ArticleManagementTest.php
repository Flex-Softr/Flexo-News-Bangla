<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'নতুন একটি সংবাদ',
            'category_id' => Category::factory()->create()->id,
            'body' => '<div>এটি সংবাদের বিস্তারিত অংশ, যা যথেষ্ট লম্বা।</div>',
            'status' => 'published',
            'tags' => 'বাজেট, ক্রিকেট',
        ], $override);
    }

    public function test_article_form_shows_recommended_image_size(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get(route('admin.articles.create'))
            ->assertOk()->assertSee('প্রস্তাবিত সাইজ', false)->assertSee('১৬০০×৯০০', false);
    }

    public function test_editor_can_publish_with_tags(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.articles.store'), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect();

        $article = Article::firstOrFail();
        $this->assertSame(ArticleStatus::Published, $article->status);
        $this->assertNotNull($article->published_at);
        $this->assertCount(2, $article->tags);
        $this->get($article->url)->assertOk();
    }

    public function test_reporter_cannot_publish_directly(): void
    {
        $reporter = User::factory()->reporter()->create();

        $this->actingAs($reporter)->post(route('admin.articles.store'), $this->payload(['is_featured' => 1]));

        $article = Article::firstOrFail();
        $this->assertSame(ArticleStatus::Pending, $article->status);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_featured, 'reporters cannot mark articles featured');
    }

    public function test_editor_blocks_survive_saving_and_render_publicly(): void
    {
        $editor = User::factory()->editor()->create();
        $body = '<figure class="fig fig--50 fig--left"><img src="/uploads/articles/x.webp" alt="ক"><figcaption>ক্যাপশন</figcaption></figure>'
            .'<div class="gallery gallery--2"><img src="/uploads/a.webp"><img src="/uploads/b.webp"></div>'
            .'<div class="embed embed--yt"><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe></div><script>alert(1)</script>';

        $this->actingAs($editor)->post(route('admin.articles.store'), $this->payload(['body' => $body]));

        $article = Article::firstOrFail();
        $this->assertStringContainsString('fig--50 fig--left', $article->body);
        $this->assertStringContainsString('gallery--2', $article->body);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $article->body);
        $this->assertStringNotContainsString('<script', $article->body);
        $this->get($article->url)->assertOk()->assertSee('figcaption', false);
    }

    public function test_body_is_sanitised_on_save(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.articles.store'), $this->payload([
            'body' => '<p>বিস্তারিত লেখা এখানে আছে</p><script>alert(1)</script>',
        ]));

        $this->assertStringNotContainsString('script', Article::firstOrFail()->body);
    }

    public function test_reporter_cannot_edit_or_delete_others_articles(): void
    {
        $reporter = User::factory()->reporter()->create();
        $others = Article::factory()->draft()->create();

        $this->actingAs($reporter)->get(route('admin.articles.edit', $others))->assertForbidden();
        $this->actingAs($reporter)->delete(route('admin.articles.destroy', $others))->assertForbidden();
    }

    public function test_reporter_cannot_edit_own_published_article_but_can_edit_own_draft(): void
    {
        $reporter = User::factory()->reporter()->create();
        $published = Article::factory()->create(['user_id' => $reporter->id]);
        $draft = Article::factory()->draft()->create(['user_id' => $reporter->id]);

        $this->actingAs($reporter)->get(route('admin.articles.edit', $published))->assertForbidden();
        $this->actingAs($reporter)->get(route('admin.articles.edit', $draft))->assertOk();
    }

    public function test_reporter_index_only_lists_own_articles(): void
    {
        $reporter = User::factory()->reporter()->create();
        Article::factory()->create(['user_id' => $reporter->id, 'title' => 'আমার লেখা']);
        Article::factory()->create(['title' => 'অন্যের লেখা']);

        $this->actingAs($reporter)->get(route('admin.articles.index'))
            ->assertOk()->assertSee('আমার লেখা')->assertDontSee('অন্যের লেখা');
    }

    public function test_editor_can_update_and_soft_delete(): void
    {
        $editor = User::factory()->editor()->create();
        $article = Article::factory()->create();

        $this->actingAs($editor)->put(route('admin.articles.update', $article), $this->payload([
            'title' => 'সংশোধিত শিরোনাম', 'category_id' => $article->category_id,
        ]))->assertSessionHasNoErrors();
        $this->assertSame('সংশোধিত শিরোনাম', $article->fresh()->title);

        $this->actingAs($editor)->delete(route('admin.articles.destroy', $article));
        $this->assertSoftDeleted($article);
    }

    public function test_editing_keeps_original_publish_time(): void
    {
        $editor = User::factory()->editor()->create();
        $article = Article::factory()->create(['published_at' => now()->subDays(3)]);
        $original = $article->published_at->toDateTimeString();

        $this->actingAs($editor)->put(route('admin.articles.update', $article), $this->payload([
            'category_id' => $article->category_id,
        ]));

        $this->assertSame($original, $article->fresh()->published_at->toDateTimeString());
    }

    public function test_image_upload_is_resized_and_stored(): void
    {
        Storage::fake('uploads');
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.articles.store'), $this->payload([
            'image' => UploadedFile::fake()->image('photo.jpg', 2400, 1600),
        ]))->assertSessionHasNoErrors();

        $article = Article::firstOrFail();
        $this->assertNotNull($article->image_path);
        Storage::disk('uploads')->assertExists($article->image_path);
        Storage::disk('uploads')->assertExists(\App\Services\ImageService::thumbPath($article->image_path));
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('uploads')->get($article->image_path))[0]);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('uploads');
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.articles.store'), $this->payload([
            'image' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ]))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_validation_errors_are_in_bangla(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.articles.store'), [])
            ->assertSessionHasErrors(['title' => 'শিরোনাম ফিল্ডটি পূরণ করা আবশ্যক।']);
    }
}
