<?php

namespace App\Lib;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Writes the website's visit, search and crawler counts. Staff signed in to the
 * back office are not counted, and no IP address is stored. Nothing here may
 * break a page, so a failed write is only logged.
 */
class WebRecorder
{
    /** How long the detail rows are kept. */
    public const KEEP_DAYS = 400;

    public static function counts(Request $request): bool
    {
        return !auth('admin')->check() && Crawlers::identify($request->userAgent()) === null;
    }

    /** A hash that identifies one person for one day only. */
    public static function visitor(Request $request): string
    {
        return hash_hmac('sha256', $request->ip() . '|' . $request->userAgent() . '|' . now()->toDateString(), (string) config('app.key'));
    }

    /** One page view. A path that is not a public page of this site is ignored. */
    public static function view(Request $request, string $path): bool
    {
        if (!self::counts($request) || !($page = self::page($path))) {
            return false;
        }

        return self::write('web_visits', [
            'visit_date' => now()->toDateString(),
            'visitor'    => self::visitor($request),
            'path'       => Str::limit($path, 250, ''),
            'route'      => $page['route'],
            'item_id'    => $page['id'],
            'source'     => TrafficSource::current($request)['source'],
            'device'     => preg_match('/Mobi|Android|iPhone|iPad/i', (string) $request->userAgent()) ? 'Mobile' : 'Desktop',
        ]);
    }

    /** One search of the products. The result count is worked out here, never taken from the browser. */
    public static function search(Request $request, string $term, ?int $results = null): bool
    {
        $term = Str::lower(Str::limit(trim(preg_replace('/\s+/u', ' ', $term)), 80, ''));

        if (mb_strlen($term) < 2 || !self::counts($request)) {
            return false;
        }

        $visitor = self::visitor($request);

        try {
            // Changing a filter reloads the page with the same words: that is one search.
            $repeat = DB::table('web_searches')->where('visitor', $visitor)->where('term', $term)
                ->where('created_at', '>=', now()->subMinutes(30))->exists();
        } catch (\Throwable $e) {
            return false;
        }

        return !$repeat && self::write('web_searches', [
            'search_date' => now()->toDateString(),
            'visitor'     => $visitor,
            'term'        => $term,
            'results'     => $results ?? ProductSearch::count($term),
        ]);
    }

    public static function crawler(Request $request, int $status): bool
    {
        if (!$bot = Crawlers::identify($request->userAgent())) {
            return false;
        }

        return self::write('web_bot_hits', [
            'hit_date' => now()->toDateString(),
            'bot'      => $bot['name'],
            'kind'     => $bot['kind'],
            'path'     => Str::limit('/' . ltrim($request->path(), '/'), 250, ''),
            'status'   => $status,
        ]);
    }

    /** @return array{route:string,id:?int}|null the public page a path belongs to */
    private static function page(string $path): ?array
    {
        if (!str_starts_with($path, '/')) {
            return null;
        }

        // The browser reports the whole path, which includes any sub-folder the site is installed in.
        $base = rtrim(request()->getBaseUrl(), '/');
        if ($base !== '' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        }

        try {
            $route = app('router')->getRoutes()->match(Request::create($path, 'GET'));
        } catch (\Throwable $e) {
            return null;
        }

        $name = (string) $route->getName();
        $public = isset(Seo::PAGES[$name]) || in_array($name, ['products.show', 'events.show', 'policy.pages', 'cookie.policy', 'pages'], true);

        // "/{slug}" matches any single word, so it counts only for a page that exists.
        if ($public && $name === 'pages' && !DB::table('pages')->where('slug', $route->parameter('slug'))->exists()) {
            $public = false;
        }

        if (!$public) {
            return null;
        }

        $id = $route->parameter('id');

        return ['route' => $name, 'id' => is_numeric($id) ? (int) $id : null];
    }

    private static function write(string $table, array $row): bool
    {
        try {
            DB::table($table)->insert($row + ['created_at' => now()]);

            // Old rows are cleared now and then, since the server may have no scheduler.
            if (random_int(1, 500) === 1) {
                $before = now()->subDays(self::KEEP_DAYS)->toDateString();
                DB::table('web_visits')->where('visit_date', '<', $before)->delete();
                DB::table('web_searches')->where('search_date', '<', $before)->delete();
                DB::table('web_bot_hits')->where('hit_date', '<', $before)->delete();
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning("Website count not written to $table: " . $e->getMessage());

            return false;
        }
    }
}
