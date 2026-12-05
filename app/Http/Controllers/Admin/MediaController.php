<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\ImageService;
use App\Support\Bangla;
use Illuminate\Support\Carbon;
use App\Services\MediaService;
use App\Services\PageCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\View\View;
use RuntimeException;

/**
 * The media library. The same JSON endpoints feed the library page and the "pick an image" window
 * that opens from the news form, settings, ads, videos and the text editor.
 */
class MediaController extends Controller
{
    private const PER_PAGE = 36;

    public function __construct(private readonly MediaService $media, private readonly ImageService $images) {}

    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            // first visit after an upgrade: bring old uploads into the library
            if (Media::query()->doesntExist()) {
                $this->media->sync();
            }

            return view('admin.media.index', [
                'count' => Media::query()->count(),
                'bytes' => (int) Media::query()->sum('size'),
                'months' => $this->months(),
                'canOptimize' => $request->user()->isNewsDesk(),
                'settings' => ['width' => $this->images->mainWidth(), 'quality' => $this->images->quality()],
            ]);
        }

        $query = Media::query()->with('user:id,name')->latest('id');

        if ($q = trim((string) $request->query('q'))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $query->where(fn ($w) => $w->where('original_name', 'like', $like)->orWhere('alt', 'like', $like)->orWhere('caption', 'like', $like));
        }
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))) {
            [$y, $m] = explode('-', $request->query('month'));
            $query->whereYear('created_at', $y)->whereMonth('created_at', $m);
        }
        [$rf, $rt] = \App\Support\DateRange::read($request);
        if ($rf) {
            $query->where('created_at', '>=', $rf);
        }
        if ($rt) {
            $query->where('created_at', '<=', $rt);
        }
        if ($request->boolean('mine')) {
            $query->where('user_id', $request->user()->id);
        }
        if ($request->boolean('unused')) {
            $query->whereNotIn('path', array_keys($this->media->usedPaths()));
        }

        $page = $query->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Media $m) => $m->toPicker($request->user()))->all(),
            'next' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
            'total' => $page->total(),
            // for the month filter in the picker and the live counters on the library page
            'months' => $this->months(),
            'stats' => bn_digits(Media::query()->count()).' টি ছবি · '.\Illuminate\Support\Number::fileSize((int) Media::query()->sum('size'), 1),
        ]);
    }

    /** @return list<array{value: string, label: string}> months that have uploads, newest first, for the filter */
    private function months(): array
    {
        return Media::query()->orderByDesc('created_at')->pluck('created_at')
            ->map(fn ($d) => $d->format('Y-m'))->unique()->values()
            ->map(fn (string $m) => [
                'value' => $m,
                // "২৩ নভেম্বর ২০২৬" -> "নভেম্বর ২০২৬"
                'label' => trim((string) preg_replace('/^\S+\s+/u', '', Bangla::date(Carbon::createFromFormat('Y-m-d', $m.'-01')))),
            ])->all();
    }

    /** Upload ONE image (the browser sends several files one after another, which gives a progress bar). */
    public function store(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('portal.images.max_upload_kb')]], [], ['file' => 'ছবি']);

        try {
            $path = $this->images->storeArticleImage($request->file('file'));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // the file is recorded by ImageService; fetch it back (and make sure it has an owner)
        $media = Media::query()->where('path', $path)->firstOrFail();
        if (! $media->user_id) {
            $media->update(['user_id' => $request->user()->id]);
        }

        return response()->json($media->load('user:id,name')->toPicker($request->user()), 201);
    }

    public function update(Request $request, Media $media): JsonResponse
    {
        Gate::authorize('manage', $media);
        $data = $request->validate(['alt' => ['nullable', 'string', 'max:200'], 'caption' => ['nullable', 'string', 'max:300']]);
        $media->update(['alt' => $data['alt'] ?? null, 'caption' => $data['caption'] ?? null]);

        return response()->json($media->toPicker($request->user()));
    }

    public function usage(Media $media): JsonResponse
    {
        return response()->json(['uses' => $this->media->usage($media)]);
    }

    public function destroy(Request $request, Media $media, PageCache $cache): JsonResponse
    {
        Gate::authorize('manage', $media);
        $this->media->delete($media);
        $cache->flush();

        return response()->json(['deleted' => 1]);
    }

    public function bulkDestroy(Request $request, PageCache $cache): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer']])['ids'];

        $deleted = $skipped = 0;
        foreach (Media::query()->whereIn('id', $ids)->get() as $media) {
            if ($request->user()->can('manage', $media)) {
                $this->media->delete($media);
                $deleted++;
            } else {
                $skipped++;
            }
        }
        $cache->flush();

        return response()->json(['deleted' => $deleted, 'skipped' => $skipped]);
    }

    /** Images that would shrink with the current size/quality settings. */
    public function optimizable(Request $request): JsonResponse
    {
        abort_unless($request->user()->isNewsDesk(), 403);

        return response()->json(['ids' => $this->media->optimizableIds($this->images->mainWidth(), $this->images->quality())]);
    }

    /** Optimize a small batch (the browser calls this repeatedly so no request runs long). */
    public function optimize(Request $request, PageCache $cache): JsonResponse
    {
        abort_unless($request->user()->isNewsDesk(), 403);
        $ids = $request->validate(['ids' => ['required', 'array', 'max:6'], 'ids.*' => ['integer']])['ids'];

        $saved = 0;
        foreach (Media::query()->whereIn('id', $ids)->get() as $media) {
            $saved += $this->media->optimize($media, $this->images->mainWidth(), $this->images->quality());
        }
        $cache->flush();

        return response()->json(['saved' => $saved, 'saved_label' => Number::fileSize($saved, 1)]);
    }

    public function sync(): JsonResponse
    {
        return response()->json(['added' => $this->media->sync()]);
    }
}
