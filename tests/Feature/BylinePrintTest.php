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

    public function test_story_shows_author_photo_name_and_title(): void
    {
        $author = $this->staff(['name' => 'আবদুল্লাহ বিন জিয়াদ', 'designation' => 'নিজস্ব প্রতিনিধি', 'avatar_path' => 'avatars/me.webp']);
        $html = $this->get($this->story($author)->url)->assertOk()->getContent();

        $this->assertStringContainsString('আবদুল্লাহ বিন জিয়াদ', $html);
        $this->assertStringContainsString('নিজস্ব প্রতিনিধি', $html);
        $this->assertStringContainsString('uploads/avatars/me.webp', $html);
    }

    public function test_without_photo_the_first_letter_is_shown_and_no_title_line_appears(): void
    {
        $author = $this->staff(['name' => 'রাহিম', 'designation' => null, 'avatar_path' => null]);
        $html = $this->get($this->story($author)->url)->getContent();

        $this->assertStringContainsString('class="byline__pic"', $html);
        $this->assertStringNotContainsString('byline__role', $html);
        $this->assertStringNotContainsString('uploads/avatars', $html);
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
