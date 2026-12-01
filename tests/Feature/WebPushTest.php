<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\PushDispatcher;
use App\Services\SettingsService;
use App\Services\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    private function enable(array $extra = []): void
    {
        app(SettingsService::class)->setMany(['push_enabled' => true, 'push_driver' => 'own', 'push_auto_breaking' => true] + $extra);
    }

    private function fake(): object
    {
        $fake = new class extends WebPushSender
        {
            public array $calls = [];

            public function send(iterable $subs, array $payload): array
            {
                $out = [];
                foreach ($subs as $s) {
                    $out[$s->id] = str_contains($s->endpoint, 'gone') ? 'gone' : 'ok';
                }
                $this->calls[] = [array_keys($out), $payload];

                return $out;
            }
        };
        $this->app->instance(WebPushSender::class, $fake);
        $this->app->forgetInstance(PushDispatcher::class);

        return $fake;
    }

    private function sub(string $name = 'a', bool $staff = false): PushSubscription
    {
        return PushSubscription::create([
            'endpoint_hash' => hash('sha256', $name), 'endpoint' => "https://fcm.googleapis.com/fcm/send/$name",
            'p256dh' => 'k', 'auth' => 'a', 'is_staff' => $staff,
        ]);
    }

    public function test_site_shows_prompt_script_only_when_enabled_and_keys_are_created(): void
    {
        $this->get('/')->assertDontSee('js/push.js');
        $this->enable();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('js/push.js', $html);
        $this->assertNotEmpty(setting('push_vapid_public'));
        $this->assertStringContainsString('data-key="'.setting('push_vapid_public').'"', $html);
    }

    public function test_subscribe_validates_host_and_is_idempotent(): void
    {
        $this->enable();
        $ok = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'BPcd_-12', 'auth' => 'au_-1']];
        $this->postJson('/push/subscribe', $ok)->assertOk();
        $this->postJson('/push/subscribe', $ok)->assertOk();
        $this->assertSame(1, PushSubscription::count());

        $this->postJson('/push/subscribe', ['endpoint' => 'https://evil.example.com/x'] + $ok)->assertStatus(422);
        $this->postJson('/push/subscribe', ['endpoint' => 'http://fcm.googleapis.com/x'] + $ok)->assertStatus(422);
        $this->postJson('/push/unsubscribe', ['endpoint' => $ok['endpoint']])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_breaking_story_is_pushed_once_and_scheduled_story_waits(): void
    {
        $this->enable();
        $fake = $this->fake();
        $this->sub('a');
        $this->sub('gone1');
        $admin = User::factory()->create(['role' => 'admin']);
        $article = Article::factory()->create(['published_at' => now()->subMinutes(5)]);
        $payload = fn (array $x = []) => $x + ['title' => 'বড় খবর', 'category_id' => $article->category_id, 'body' => str_repeat('লেখা ', 20), 'status' => 'published'];

        $this->actingAs($admin)->put(route('admin.articles.update', $article), $payload(['is_breaking' => '1']))->assertSessionHasNoErrors();
        $fake->calls || app(PushDispatcher::class)->tick();
        $this->assertCount(1, $fake->calls);
        $this->assertSame('বড় খবর', $fake->calls[0][1]['title']);
        $this->assertSame(1, PushSubscription::count(), 'dead endpoint removed');
        $this->assertNotNull($article->fresh()->push_sent_at);

        // saving again must not push again
        $this->actingAs($admin)->put(route('admin.articles.update', $article), $payload(['is_breaking' => '1']));
        app(PushDispatcher::class)->tick();
        $this->assertSame(1, PushCampaign::count());

        // ordinary story: nothing unless ticked
        $other = Article::factory()->create(['published_at' => now()->subMinutes(5)]);
        $p2 = ['title' => 'সাধারণ', 'category_id' => $other->category_id, 'body' => str_repeat('লেখা ', 20), 'status' => 'published'];
        $this->actingAs($admin)->put(route('admin.articles.update', $other), $p2);
        app(PushDispatcher::class)->tick();
        $this->assertSame(1, PushCampaign::count());
        $this->actingAs($admin)->put(route('admin.articles.update', $other), $p2 + ['send_push' => '1']);
        app(PushDispatcher::class)->tick();
        $this->assertSame(2, PushCampaign::count());
    }

    public function test_batches_respect_budget_and_hourly_limit(): void
    {
        $this->enable(['push_hourly_limit' => 2]);
        $fake = $this->fake();
        foreach (range(1, 5) as $i) {
            $this->sub("s$i");
        }
        $dispatcher = app(PushDispatcher::class);
        $c = $dispatcher->broadcast('হ্যালো', null, url('/'));
        $this->assertSame(2, $dispatcher->tick(2));
        $this->assertSame('sending', $c->fresh()->status);
        $dispatcher->tick(2);
        $dispatcher->tick(2);
        $this->assertSame('done', $c->fresh()->status);
        $this->assertSame(5, $c->fresh()->sent);

        $a = Article::factory()->create(['push_pending' => true, 'published_at' => now()->subMinute()]);
        $b = Article::factory()->create(['push_pending' => true, 'published_at' => now()->subMinute()]);
        $dispatcher->tick();
        $dispatcher->tick();
        $this->assertSame(1, PushCampaign::where('article_id', '!=', null)->count(), 'second one waits for the hourly limit');
    }

    public function test_test_mode_goes_only_to_staff_and_page_is_staff_only(): void
    {
        $this->enable();
        $fake = $this->fake();
        $this->sub('pub');
        $staff = $this->sub('stf', true);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.push.index'))->assertOk()->assertSee('পুশ নোটিফিকেশন');
        $this->actingAs($admin)->post(route('admin.push.send'), ['title' => 'টেস্ট', 'test' => '1'])->assertSessionHasNoErrors();
        app(PushDispatcher::class)->tick();
        $this->assertSame([[$staff->id]], array_column($fake->calls, 0));

        $author = User::factory()->create(['role' => 'reporter']);
        $this->actingAs($author)->get(route('admin.push.index'))->assertForbidden();
    }
}
