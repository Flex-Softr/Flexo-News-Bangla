<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a web-push notification for one article through OneSignal (free plan to start).
 * Keys come from Admin -> সাইট সেটিংস -> পুশ নোটিফিকেশন. A failure is logged and never
 * breaks publishing; the editor can simply tick the box again.
 */
class PushService
{
    public function configured(): bool
    {
        return (bool) setting('push_enabled') && setting('onesignal_app_id') && setting('onesignal_api_key');
    }

    public function send(Article $article): bool
    {
        if (! $this->configured() || ! $article->is_visible) {
            return false;
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders(['Authorization' => 'Key '.setting('onesignal_api_key')])
                ->acceptJson()
                ->post('https://api.onesignal.com/notifications?c=push', array_filter([
                    'app_id' => setting('onesignal_app_id'),
                    'included_segments' => ['Subscribed Users'],
                    'target_channel' => 'push',
                    'headings' => ['en' => setting('site_name')],
                    'contents' => ['en' => Str::limit($article->title, 120)],
                    'url' => $article->url,
                    'chrome_web_image' => $article->image_path ? $article->image_url : null,
                ]));
        } catch (Throwable $e) {
            Log::warning('Push failed: '.$e->getMessage());

            return false;
        }

        if ($response->failed()) {
            Log::warning('Push rejected by OneSignal: '.$response->body());

            return false;
        }

        // Raw update: no model events, so the page cache is not flushed just for this.
        Article::query()->whereKey($article->id)->toBase()->update(['push_sent_at' => now()]);

        return true;
    }
}
