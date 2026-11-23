<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * The one place that decides "how many rows per page" for every dashboard table.
 *
 * Order of precedence: ?per_page=NN in the URL (also remembered in the session for that list),
 * then what the person chose last time, then the default. Always clamped to portal.pagination.min..max,
 * so nobody can ask for a million rows.
 * Pair it with <x-admin.pager :paginator="$rows" /> in the view.
 */
final class Paging
{
    public static function perPage(Request $request, string $key, ?int $default = null): int
    {
        $default ??= (int) config('portal.pagination.admin', 20);
        $session = $request->hasSession() ? $request->session() : null;
        $stored = $session instanceof Session ? $session->get("per_page.$key") : null;

        $asked = $request->query('per_page');
        $value = is_numeric($asked) ? (int) $asked : (is_numeric($stored) ? (int) $stored : $default);
        $value = max((int) config('portal.pagination.min', 5), min((int) config('portal.pagination.max', 200), $value));

        if (is_numeric($asked) && $session instanceof Session) {
            $session->put("per_page.$key", $value);
        }

        return $value;
    }

    /** Paginate any query with the chosen page size, keeping the filters in the page links. */
    public static function paginate(EloquentBuilder|Builder $query, Request $request, string $key, ?int $default = null): LengthAwarePaginator
    {
        return $query->paginate(self::perPage($request, $key, $default))->withQueryString();
    }
}
