<?php

namespace Tests\Feature;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function stamp(): int
    {
        return now()->getTimestampMs() - 10_000; // "page opened 10 s ago"
    }

    private function contact(array $over = []): array
    {
        return $over + ['name' => 'রহিম', 'email' => 'r@example.com', 'message' => 'আপনাদের সাইট খুব ভালো লাগল।', '_t' => $this->stamp()];
    }

    public function test_forms_render_and_footer_links_exist(): void
    {
        $this->get('/contact')->assertOk()->assertSee('যোগাযোগ')->assertSee('name="_t"', false);
        $this->get('/send-news')->assertOk()->assertSee('খবরের শিরোনাম');
        $this->get('/')->assertSee(route('news.send'), false);
    }

    public function test_contact_message_is_stored(): void
    {
        $this->post('/contact', $this->contact())->assertRedirect(route('contact', ['sent' => 1]));
        $this->assertDatabaseHas('submissions', ['type' => 'contact', 'name' => 'রহিম', 'email' => 'r@example.com']);
        $this->get('/contact?sent=1')->assertSee('ধন্যবাদ');
    }

    public function test_html_is_stripped_and_validation_errors_are_shown(): void
    {
        $this->post('/contact', $this->contact(['name' => '<b>করিম</b>']));
        $this->assertSame('করিম', Submission::first()->name);

        $this->post('/contact', $this->contact(['email' => 'bad', 'message' => 'ছোট']))
            ->assertStatus(422)->assertSee('বার্তা');
        $this->assertSame(1, Submission::count());
    }

    public function test_bots_are_stopped(): void
    {
        $this->post('/contact', $this->contact(['website' => 'http://spam']))->assertRedirect();            // honeypot
        $this->post('/contact', $this->contact(['_t' => now()->getTimestampMs()]))->assertStatus(422);     // too fast
        $this->post('/contact', array_diff_key($this->contact(), ['_t' => 1]))->assertStatus(422);         // no stamp
        $this->assertSame(0, Submission::count());
    }

    public function test_news_tip_with_photo_is_stored(): void
    {
        $this->post('/send-news', [
            'name' => 'সুমন', 'phone' => '01712345678', 'subject' => 'গ্রামে আগুন', 'location' => 'মধুপুর',
            'message' => 'গতকাল রাতে একটি ঘর পুড়ে গেছে।', '_t' => $this->stamp(),
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 600)],
        ])->assertRedirect(route('news.send', ['sent' => 1]));

        $s = Submission::firstOrFail();
        $this->assertSame('news', $s->type);
        $this->assertCount(1, $s->photos);
        $this->assertFileExists(public_path('uploads/'.$s->photos[0]));
        @unlink(public_path('uploads/'.$s->photos[0]));
    }

    public function test_news_requires_phone_and_headline(): void
    {
        $this->post('/send-news', ['name' => 'x', 'message' => 'কিছু একটা লিখলাম এখানে', '_t' => $this->stamp()])
            ->assertStatus(422);
        $this->assertSame(0, Submission::count());
    }

    public function test_admin_inbox_lists_marks_read_and_deletes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $s = Submission::create(['type' => 'contact', 'name' => 'রহিম', 'message' => 'হ্যালো হ্যালো হ্যালো']);

        $this->actingAs($admin)->get(route('admin.inbox.index'))->assertOk()->assertSee('রহিম');
        $this->assertSame(1, Submission::unreadCount());
        $this->actingAs($admin)->get(route('admin.inbox.show', $s))->assertOk()->assertSee('হ্যালো');
        $this->assertSame(0, Submission::unreadCount());
        $this->actingAs($admin)->delete(route('admin.inbox.destroy', $s))->assertRedirect(route('admin.inbox.index'));
        $this->assertSame(0, Submission::count());
    }

    public function test_reporter_cannot_open_inbox(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'reporter']))->get(route('admin.inbox.index'))->assertForbidden();
    }
}
