<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\LocationImporter;
use App\Services\LocationTree;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * লোকেশন: one tree of any depth. The list is a drill-down (one level at a time) so it stays
 * fast and readable with thousands of places; bigger jobs go through the CSV import.
 */
class LocationController extends Controller
{
    public function __construct(private readonly LocationTree $tree) {}

    public function index(Request $request)
    {
        Gate::authorize('manage-categories');
        $parent = $request->filled('parent') ? Location::query()->find((int) $request->query('parent')) : null;

        $children = Location::query()->where('parent_id', $parent?->id)
            ->withCount(['children', 'articles'])->orderBy('position')->orderBy('id')->get();

        return view('admin.locations.index', [
            'parent' => $parent,
            'trail' => $parent?->trail() ?? collect(),
            'children' => $children,
            'total' => Location::query()->count(),
            'levels' => Location::levelNames(),
            'childLevel' => Location::levelNames()[$parent ? $parent->depth + 1 : 0] ?? 'এলাকা',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-categories');
        $data = $request->validate([
            'names' => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:locations,id'],
        ], ['names.required' => 'নাম লিখুন।']);

        $parent = $data['parent_id'] ?? null ? Location::query()->find($data['parent_id']) : null;
        $made = 0;
        try {
            foreach (preg_split('/\R/u', $data['names']) as $name) {
                if (trim($name) !== '') {
                    $this->tree->create(mb_substr(trim($name), 0, 120), $parent);
                    $made++;
                }
            }
        } catch (\DomainException $e) {
            return back()->withErrors(['names' => $e->getMessage()]);
        }

        return back()->with('success', bn_digits($made).' টি লোকেশন যোগ হয়েছে।');
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('manage-categories');
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $this->tree->rename($location, $data['name']);
        $location->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'সংরক্ষণ হয়েছে।');
    }

    public function destroy(Location $location): RedirectResponse
    {
        Gate::authorize('manage-categories');
        $count = Location::query()->where('path', 'like', $location->path.'%')->count();
        $parent = $location->parent_id;
        $location->delete(); // children and article links cascade

        return redirect()->route('admin.locations.index', array_filter(['parent' => $parent]))
            ->with('success', 'মোছা হয়েছে ('.bn_digits($count).' টি লোকেশন)। সংবাদ মোছা হয়নি, শুধু লোকেশন-সংযোগ সরেছে।');
    }

    public function settings(Request $request, SettingsService $settings): RedirectResponse
    {
        Gate::authorize('manage-categories');
        $data = $request->validate(['location_levels' => ['required', 'string', 'max:200']]);
        $settings->setMany([
            'location_levels' => collect(explode(',', $data['location_levels']))->map(fn ($s) => trim($s))->filter()->implode(','),
            'locations_required' => $request->boolean('locations_required'),
        ]);

        return back()->with('success', 'সংরক্ষণ হয়েছে।');
    }

    /* ----------------------------------------------------------------- import / export */

    public function importForm()
    {
        Gate::authorize('manage-categories');

        return view('admin.locations.import', [
            'total' => Location::query()->count(),
            'levels' => Location::levelNames(),
        ]);
    }

    public function import(Request $request, LocationImporter $importer): RedirectResponse
    {
        Gate::authorize('manage-categories');
        $request->validate([
            'file' => ['nullable', 'file', 'max:8192', 'mimes:csv,txt'],
            'text' => ['nullable', 'string', 'max:2000000'],
        ]);
        $csv = $request->file('file') ? (string) file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('text');
        if (trim($csv) === '') {
            return back()->withErrors(['file' => 'একটি CSV ফাইল দিন অথবা নিচের ঘরে লোকেশন পেস্ট করুন।']);
        }

        return back()->with('success', $this->report($importer->import($csv, $request->boolean('has_header'))));
    }

    /** One click: 8 divisions + 64 districts of Bangladesh. */
    public function importDefaults(LocationImporter $importer): RedirectResponse
    {
        Gate::authorize('manage-categories');

        return back()->with('success', $this->report($importer->import((string) file_get_contents(database_path('data/bd-divisions-districts.csv')))));
    }

    public function export(): StreamedResponse
    {
        Gate::authorize('manage-categories');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $names = Location::query()->pluck('name', 'id');
            Location::query()->orderBy('path')->chunk(500, function ($rows) use ($out, $names) {
                foreach ($rows as $loc) {
                    // one row per place that has no children would lose nothing, but listing every place keeps it simple to re-import
                    fputcsv($out, collect(array_filter(explode(',', $loc->path)))->map(fn ($id) => $names[(int) $id] ?? '')->all());
                }
            });
            fclose($out);
        }, 'locations-'.date('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sample(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF";
            echo "খুলনা,খুলনা,দাকোপ,সুতারখালী,১ নং ওয়ার্ড\n";
            echo "খুলনা,খুলনা,দাকোপ,সুতারখালী,২ নং ওয়ার্ড\n";
            echo "খুলনা,খুলনা,ডুমুরিয়া\n";
            echo "খুলনা,বাগেরহাট\n";
            echo "বরিশাল,ভোলা,চরফ্যাশন\n";
        }, 'locations-sample.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Used by the "locations" box on the news form (type a name, pick from the list). */
    public function search(Request $request): JsonResponse
    {
        if ($request->has('parent')) {
            $parent = (int) $request->query('parent');

            return response()->json(Location::query()->where('parent_id', $parent ?: null)->orderBy('position')->orderBy('name')
                ->get(['id', 'name'])->map(fn ($l) => ['id' => $l->id, 'name' => $l->name])->values());
        }

        $q = trim((string) $request->query('q'));
        $query = Location::query()->orderBy('depth')->orderBy('name')->limit(20);
        if ($q !== '') {
            $query->where('name', 'like', '%'.addcslashes($q, '%_\\').'%');
        } else {
            $query->where('depth', 0);
        }
        $found = $query->get(['id', 'name', 'path']);

        $labels = Location::labelsFor($found);

        return response()->json($found->map(fn ($l) => ['id' => $l->id, 'label' => $labels[$l->id]])->values());
    }

    private function report(array $r): string
    {
        return 'ইম্পোর্ট শেষ: নতুন '.bn_digits($r['created']).' টি লোকেশন যোগ হয়েছে ('.bn_digits($r['rows']).' সারি পড়া হয়েছে)।'
            .($r['skipped'] ? ' '.bn_digits($r['skipped']).' টি বাদ গেছে (স্তর বেশি বা সীমা ছাড়িয়েছে)।' : '');
    }
}
