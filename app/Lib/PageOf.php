<?php

namespace App\Lib;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Standard pagination for the few screens that cannot hand a query to AjaxTable::paginateFor() because what they
 * list is computed in PHP (a tree, a merged queue, rows with a derived figure). Same page-size whitelist as
 * AjaxTable (50/100/200/500/All, All capped at 5000), same Laravel paginator, same ->links() in the view, and the
 * query string kept on the links.
 */
class PageOf
{
    public const OPTIONS = [50, 100, 200, 500, 'All'];
    public const ALL_CAP = 5000;

    public static function perPage(Request $request, int $default = 50): int
    {
        $asked = $request->input('pagination', $default);

        if (is_string($asked) && strcasecmp($asked, 'All') === 0) {
            return self::ALL_CAP;
        }

        $asked = is_scalar($asked) ? (int) $asked : $default;

        return in_array($asked, self::OPTIONS, true) ? $asked : $default;
    }

    public static function collection(Request $request, Collection $items, int $default = 50, string $pageName = 'page'): LengthAwarePaginator
    {
        $per  = self::perPage($request, $default);
        $page = max(1, (int) $request->input($pageName, 1));

        return (new LengthAwarePaginator($items->forPage($page, $per)->values(), $items->count(), $per, $page, [
            'path'     => $request->url(),
            'pageName' => $pageName,
        ]))->appends(\Illuminate\Support\Arr::except((array) $request->query(), [$pageName]));
    }
}
