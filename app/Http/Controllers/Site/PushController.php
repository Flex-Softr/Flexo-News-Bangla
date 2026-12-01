<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Browser says "allow notifications" / "stop". Public, no login, so it is strictly validated. */
class PushController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        abort_unless(app(\App\Services\PushDispatcher::class)->ownDriver(), 404);

        $d = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:600'],
            'keys.p256dh' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'keys.auth' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
        ]);
        abort_unless(PushSubscription::allowedHost((string) parse_url($d['endpoint'], PHP_URL_HOST)), 422);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $d['endpoint'])],
            ['endpoint' => $d['endpoint'], 'p256dh' => $d['keys']['p256dh'], 'auth' => $d['keys']['auth'], 'agent' => substr((string) $request->userAgent(), 0, 120)],
        );

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $endpoint = (string) $request->input('endpoint');
        if ($endpoint !== '') {
            PushSubscription::query()->where('endpoint_hash', hash('sha256', $endpoint))->delete();
        }

        return response()->json(['ok' => true]);
    }
}
