<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Messages and news tips sent through the public forms. */
class InboxController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manage-inbox');

        $type = in_array($request->query('type'), ['contact', 'news'], true) ? $request->query('type') : null;
        $range = \App\Support\DateRange::read($request);
        $items = Submission::query()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($request->boolean('unread'), fn ($q) => $q->unread())
            ->when($range[0], fn ($q) => $q->where('created_at', '>=', $range[0]))
            ->when($range[1], fn ($q) => $q->where('created_at', '<=', $range[1]))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.inbox.index', ['items' => $items, 'type' => $type, 'unreadOnly' => $request->boolean('unread')]);
    }

    public function show(Submission $submission)
    {
        Gate::authorize('manage-inbox');

        if ($submission->read_at === null) {
            $submission->forceFill(['read_at' => now()])->save();
        }

        return view('admin.inbox.show', ['item' => $submission]);
    }

    public function destroy(Submission $submission): RedirectResponse
    {
        Gate::authorize('manage-inbox');

        // Photos are also registered in the media library, which owns the files (delete() skips those).
        foreach ((array) $submission->photos as $path) {
            app(ImageService::class)->delete($path);
        }
        $submission->delete();

        return redirect()->route('admin.inbox.index')->with('success', 'বার্তা মুছে ফেলা হয়েছে।');
    }
}
