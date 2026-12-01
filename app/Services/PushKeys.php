<?php

namespace App\Services;

use Minishlink\WebPush\VAPID;

/** The site's VAPID key pair. Created once, the first time push is used, and stored in settings. */
class PushKeys
{
    /** @return array{public: string, private: string} */
    public function pair(): array
    {
        $public = setting('push_vapid_public');
        $private = setting('push_vapid_private');

        if (! $public || ! $private) {
            $k = VAPID::createVapidKeys();
            app(SettingsService::class)->setMany(['push_vapid_public' => $k['publicKey'], 'push_vapid_private' => $k['privateKey']]);
            [$public, $private] = [$k['publicKey'], $k['privateKey']];
        }

        return ['public' => $public, 'private' => $private];
    }

    public function publicKey(): string
    {
        return $this->pair()['public'];
    }
}
