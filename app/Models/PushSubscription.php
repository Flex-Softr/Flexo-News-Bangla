<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushSubscription extends Model
{
    protected $fillable = ['endpoint_hash', 'endpoint', 'p256dh', 'auth', 'is_staff', 'agent'];

    protected function casts(): array
    {
        return ['is_staff' => 'boolean'];
    }

    /** Browsers only ever talk to their vendor's push service; anything else is rejected. */
    public static function allowedHost(string $host): bool
    {
        $host = strtolower($host);
        foreach (['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'push.apple.com', 'notify.windows.com', 'push.services.mozilla.com'] as $ok) {
            if ($host === $ok || str_ends_with($host, '.'.$ok)) {
                return true;
            }
        }

        return false;
    }
}
