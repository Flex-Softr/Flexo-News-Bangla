<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ByLinePrintTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $extra = []): User
    {
        return User::factory()->create(['role' => 'admin'] + $extra);
    }

    private function story(User $author): Article
    {
        return Article::factory()->create(['user_id' => $author->id]);
    }

    public function test_story_shows_the_chosen_reporter_not_the_staff_author(): void
    {
        $author = $this->staff(['name' => 'ডেস্কের স্টাফ', 'designation' => 'সাব এডিটর', 'avatar_path' => 'avatars/staff.webp']);
        $reporter = \App\Models\Reporter::create(['name' => 'আবদুল্লাহ বিন জিয়াদ', 'designation' => 'নিজস্ব প্রতিনিধি', 'photo_path' => 'reporters/me.webp']);
        $article = $this->story($author);
        $article->update(['reporter_id' => $reporter->id]);
        $html = $this->get($article->url)->assertOk()->getContent();

        $this->assertStringContainsString('আবদুল্লাহ বিন জিয়াদ', $html);
        $this->assertStringContainsString('নিজস্ব প্রতিনিধি', $html);
        $this->assertStringContainsString('uploads/reporters/me.webp', $html);
        $this->assertStringNotContainsString('ডেস্কের স্টাফ', $html);
        $this->assertStringNotContainsString('uploads/avatars/staff.webp', $html);
    }

    public function test_without_a_reporter_the_story_shows_desk_report_never_the_logged_in_staff(): void
    {
        $author = $this->staff(['name' => 'রাহিম', 'designation' => 'সাব এডিটর', 'avatar_path' => 'avatars/r.webp']);
        $html = $this->get($this->story($author)->url)->getContent();

        $this->assertStringContainsString('ডেস্ক রিপোর্ট', $html);
        $this->assertStringContainsString('class="byline__pic"', $html);
        $this->assertStringNotContainsString('byline__role', $html);
        $this->assertStringNotContainsString('uploads/avatars', $html);
        $this->assertStringNotContainsString('সাব এডিটর', $html);
    }

    public function test_admin_manages_reporters_and_picks_one_on_a_story(): void
    {
        $admin = $this->staff();
        $this->actingAs($admin)->post(route('admin.reporters.store'), ['name' => 'কামাল হোসেন', 'designation' => 'চাঁদপুর প্রতিনিধি', 'is_active' => '1'])->assertSessionHasNoErrors();
        $reporter = \App\Models\Reporter::firstOrFail();
        $this->actingAs($admin)->get(route('admin.reporters.index'))->assertOk()->assertSee('কামাল হোসেন');

        $article = $this->story($admin);
        $this->actingAs($admin)->put(route('admin.articles.update', $article), [
            'title' => 'নতুন শিরোনাম', 'category_id' => $article->category_id, 'body' => str_repeat('লেখা ', 20),
            'status' => 'published', 'reporter_id' => $reporter->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($reporter->id, $article->fresh()->reporter_id);
        $this->get($article->fresh()->url)->assertSee('কামাল হোসেন')->assertSee('চাঁদপুর প্রতিনিধি');

        $this->actingAs($admin)->delete(route('admin.reporters.destroy', $reporter))->assertRedirect();
        $this->assertNull($article->fresh()->reporter_id);
        $this->get($article->fresh()->url)->assertSee('ডেস্ক রিপোর্ট');
    }

    public function test_admin_can_save_designation_and_upload_then_remove_a_photo(): void
    {
        $admin = $this->staff();
        $reporter = User::factory()->create(['role' => 'reporter']);
        $payload = ['name' => $reporter->name, 'email' => $reporter->email, 'username' => $reporter->username ?? 'rep1', 'role' => 'reporter', 'is_active' => 1, 'designation' => 'ঢাকা বিশ্ববিদ্যালয় প্রতিনিধি'];

        $this->actingAs($admin)->put(route('admin.users.update', $reporter), $payload + ['avatar' => UploadedFile::fake()->image('me.png', 600, 600)])->assertSessionHasNoErrors();
        $reporter->refresh();
        $this->assertSame('ঢাকা বিশ্ববিদ্যালয় প্রতিনিধি', $reporter->designation);
        $this->assertNotNull($reporter->avatar_path);
        $file = public_path('uploads/'.$reporter->avatar_path);
        $this->assertFileExists($file);

        $this->actingAs($admin)->put(route('admin.users.update', $reporter), $payload + ['remove_avatar' => 1])->assertSessionHasNoErrors();
        $this->assertNull($reporter->refresh()->avatar_path);
        // the file itself stays in the media library (it owns every uploaded picture); tidy the test upload
        @unlink($file);
    }

    public function test_non_images_are_rejected_as_avatar(): void
    {
        $admin = $this->staff();
        $u = User::factory()->create(['role' => 'reporter']);
        $this->actingAs($admin)->put(route('admin.users.update', $u), ['name' => 'x', 'email' => $u->email, 'username' => 'abc123', 'role' => 'reporter',
            'avatar' => UploadedFile::fake()->create('evil.php', 10, 'text/x-php')])->assertSessionHasErrors('avatar');
    }

    public function test_print_button_follows_the_setting_and_page_has_print_parts(): void
    {
        $url = $this->story($this->staff())->url;
        $html = $this->get($url)->getContent();
        $this->assertStringContainsString('data-print', $html);
        $this->assertStringContainsString('class="print-head"', $html);
        $this->assertStringContainsString('class="print-foot"', $html);
        $this->assertStringContainsString(urldecode($url), $html); // original link printed in the footer

        app(\App\Services\SettingsService::class)->setMany(['show_print_button' => '0']);
        $this->assertStringNotContainsString('data-print>', $this->get($url)->getContent());
    }
}
