<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Services\PushDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class PushController extends Controller
{
    public function index(PushDispatcher $push)
    {
        Gate::authorize('manage-push');

        $beat = Cache::get('push:heartbeat');

        return view('admin.push.index', [
            'enabled' => $push->ownDriver(),
            'subscribers' => PushSubscription::query()->count(),
            'staff' => PushSubscription::query()->where('is_staff', true)->count(),
            'campaigns' => PushCampaign::query()->latest('id')->limit(20)->get(),
            'cronOk' => $beat && now()->timestamp - $beat < 180,
            'cronSeen' => $beat ? \Illuminate\Support\Carbon::createFromTimestamp($beat) : null,
        ]);
    }

    /** "Use this browser for test messages": the same subscription, tagged as staff. */
    public function register(Request $request)
    {
        Gate::authorize('manage-push');
        $d = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:600'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        abort_unless(PushSubscription::allowedHost((string) parse_url($d['endpoint'], PHP_URL_HOST)), 422);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $d['endpoint'])],
            ['endpoint' => $d['endpoint'], 'p256dh' => $d['keys']['p256dh'], 'auth' => $d['keys']['auth'], 'is_staff' => true, 'agent' => substr((string) $request->userAgent(), 0, 120)],
        );

        return response()->json(['ok' => true]);
    }

    public function send(Request $request, PushDispatcher $push): RedirectResponse
    {
        Gate::authorize('manage-push');
        $d = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'body' => ['nullable', 'string', 'max:240'],
            'url' => ['nullable', 'url', 'max:500'],
            'test' => ['nullable', 'boolean'],
        ]);
        $test = $request->boolean('test');
        $c = $push->broadcast($d['title'], $d['body'] ?? null, ($d['url'] ?? null) ?: url('/'), null, $test);
        defer(fn () => app(PushDispatcher::class)->tick());

        return back()->with('success', $c->total
            ? "পাঠানোর লাইনে দেওয়া হয়েছে ({$c->total} জন)। কয়েক মিনিটে সবাইকে যাবে।"
            : ($test ? 'কোনো স্টাফ ব্রাউজার নিবন্ধিত নেই — আগে "এই ব্রাউজার যোগ করুন" চাপুন।' : 'কোনো সাবস্ক্রাইবার নেই।'));
    }
}
