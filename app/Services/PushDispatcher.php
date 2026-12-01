<?php

namespace App\Services;

use App\Models\Article;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Own web-push pipeline.
 *  - An article is marked `push_pending` (editor ticked the box, or it is breaking news).
 *  - tick() (run every minute by the scheduler) turns a pending article that is now live into a
 *    campaign, then sends it to a limited batch of subscribers per run, so a shared server is never overloaded.
 */
class PushDispatcher
{
    public function __construct(private readonly WebPushSender $sender) {}

    /** 'own' | 'onesignal'. Sites that already had OneSignal keys before this feature keep using it. */
    public function driver(): string
    {
        $chosen = app(SettingsService::class)->all()['push_driver'] ?? null;

        return $chosen ?: (setting('onesignal_app_id') ? 'onesignal' : 'own');
    }

    public function ownDriver(): bool
    {
        return (bool) setting('push_enabled') && $this->driver() === 'own';
    }

    /** Ticks the box / auto-breaking: remember that this article wants a push. */
    public function queueArticle(Article $article, bool $requested): string
    {
        $auto = (bool) setting('push_auto_breaking') && $article->is_breaking;
        if (! $requested && ! $auto) {
            return '';
        }
        if ($article->push_sent_at) {
            return $requested ? ' (এই সংবাদের পুশ আগেই পাঠানো হয়েছে)' : '';
        }
        // a breaking flag on an old story must not wake everybody up
        if ($article->published_at && $article->published_at->lt(now()->subHours(12))) {
            return $requested ? ' (পুশ পাঠানো হয়নি: সংবাদটি অনেক পুরনো)' : '';
        }

        Article::query()->whereKey($article->id)->toBase()->update(['push_pending' => true]);

        return $article->is_visible ? ' পুশ নোটিফিকেশন পাঠানো হচ্ছে।' : ' পুশ নোটিফিকেশন প্রকাশের সময় যাবে।';
    }

    /** One scheduler run. Returns how many notifications were handed to the push services. */
    public function tick(?int $budget = null): int
    {
        Cache::put('push:heartbeat', now()->timestamp, now()->addDay());
        $this->promote();

        $campaign = PushCampaign::query()->whereIn('status', ['queued', 'sending'])->orderBy('id')->first();

        return $campaign ? $this->sendBatch($campaign, $budget ?? max(20, (int) setting('push_batch', 200))) : 0;
    }

    /** Direct message from the admin page (test = only staff browsers). */
    public function broadcast(string $title, ?string $body, string $url, ?string $image = null, bool $test = false, ?int $articleId = null): PushCampaign
    {
        $total = PushSubscription::query()->when($test, fn ($q) => $q->where('is_staff', true))->count();

        return PushCampaign::create([
            'article_id' => $articleId, 'title' => Str::limit($title, 140, ''), 'body' => $body ? Str::limit($body, 240, '') : null,
            'url' => $url, 'image' => $image, 'is_test' => $test, 'total' => $total,
            'status' => $total ? 'queued' : 'done', 'finished_at' => $total ? null : now(),
        ]);
    }

    private function promote(): void
    {
        $limit = max(1, (int) setting('push_hourly_limit', 6));
        $used = PushCampaign::query()->where('is_test', false)->where('created_at', '>=', now()->subHour())->count();

        Article::query()->where('push_pending', true)->orderBy('published_at')->get()->each(function (Article $a) use (&$used, $limit) {
            if (! $a->is_visible) {
                return; // still a draft or scheduled: wait
            }
            if ($a->published_at->lt(now()->subHours(12))) {
                Article::query()->whereKey($a->id)->toBase()->update(['push_pending' => false]);

                return;
            }
            if ($used >= $limit) {
                return; // too many in the last hour: keeps readers from being spammed
            }
            // one broken article must never block the ones behind it
            $done = ['push_pending' => false];
            try {
                $this->broadcast($a->title, $a->excerpt ?: null, $a->url, $a->image_path ? $a->image_url : null, false, $a->id);
                $done['push_sent_at'] = now();
                $used++;
            } catch (Throwable $e) {
                Log::warning('Push campaign not created: '.$e->getMessage());
            }
            Article::query()->whereKey($a->id)->toBase()->update($done);
        });
    }

    private function sendBatch(PushCampaign $c, int $budget): int
    {
        $subs = PushSubscription::query()
            ->when($c->is_test, fn ($q) => $q->where('is_staff', true))
            ->where('id', '>', $c->cursor)->orderBy('id')->limit($budget)->get();

        if ($subs->isEmpty()) {
            $c->update(['status' => 'done', 'finished_at' => now()]);

            return 0;
        }

        $payload = array_filter(['title' => $c->title, 'body' => $c->body, 'url' => $c->url, 'image' => $c->image, 'tag' => 'c'.$c->id]);
        try {
            $result = $this->sender->send($subs, $payload);
        } catch (Throwable $e) {
            Log::warning('Push batch failed: '.$e->getMessage());
            $c->update(['status' => 'done', 'finished_at' => now(), 'failed' => $c->failed + $subs->count()]);

            return 0;
        }

        $gone = array_keys(array_filter($result, fn ($r) => $r === 'gone'));
        if ($gone) {
            PushSubscription::query()->whereIn('id', $gone)->delete();
        }
        $ok = count(array_filter($result, fn ($r) => $r === 'ok'));
        $c->update([
            'status' => 'sending', 'cursor' => $subs->last()->id,
            'sent' => $c->sent + $ok, 'failed' => $c->failed + ($subs->count() - $ok),
        ]);

        if ($subs->count() < $budget) {
            $c->update(['status' => 'done', 'finished_at' => now()]);
        }

        return $ok;
    }
}
