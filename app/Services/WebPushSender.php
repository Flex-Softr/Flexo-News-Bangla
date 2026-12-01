<?php

namespace App\Services;

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Talks to the browsers' push services. Tests swap this class for a fake.
 */
class WebPushSender
{
    /**
     * @param  iterable<\App\Models\PushSubscription>  $subs
     * @param  array<string, mixed>  $payload
     * @return array<int, string> subscription id => 'ok' | 'gone' | 'error'
     */
    public function send(iterable $subs, array $payload): array
    {
        $keys = app(PushKeys::class)->pair();
        $webPush = new WebPush(['VAPID' => [
            'subject' => config('app.url'),
            'publicKey' => $keys['public'],
            'privateKey' => $keys['private'],
        ]], ['TTL' => 6 * 3600, 'urgency' => 'high'], new \GuzzleHttp\Client(['timeout' => 12, 'connect_timeout' => 6, 'http_errors' => false]), null, null, null, app('log'));
        $webPush->setReuseVAPIDHeaders(true);

        $byEndpoint = [];
        foreach ($subs as $s) {
            $byEndpoint[$s->endpoint] = $s->id;
            $webPush->queueNotification(
                Subscription::create(['endpoint' => $s->endpoint, 'publicKey' => $s->p256dh, 'authToken' => $s->auth, 'contentEncoding' => 'aes128gcm']),
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            );
        }

        $result = [];
        foreach ($webPush->flush() as $report) {
            $id = $byEndpoint[$report->getEndpoint()] ?? null;
            if ($id === null) {
                continue;
            }
            $result[$id] = $report->isSuccess() ? 'ok' : ($report->isSubscriptionExpired() ? 'gone' : 'error');
        }

        return $result;
    }
}
