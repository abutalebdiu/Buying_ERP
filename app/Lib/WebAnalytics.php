<?php

namespace App\Lib;

use App\Models\Setting\Frontend;
use App\Models\Website\WebsiteClick;
use App\Models\Website\WebsiteLead;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** The figures on the Visitor Analytics screen. */
class WebAnalytics
{
    /** days => label */
    public const RANGES = [1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days'];

    /** Sources that are an AI assistant sending somebody to the site. */
    public const AI_SOURCES = ['ChatGPT', 'Perplexity', 'Gemini', 'Copilot', 'Claude', 'DeepSeek', 'Meta AI', 'Grok'];

    public static function report(int $days): array
    {
        $from = today()->subDays($days - 1);
        $date = $from->toDateString();

        $visits = fn () => DB::table('web_visits')->where('visit_date', '>=', $date);
        $leads = fn () => WebsiteLead::where('created_at', '>=', $from);

        $visitorsBySource = $visits()->selectRaw('source, count(distinct visitor) as total')->groupBy('source')->pluck('total', 'source');
        $leadsBySource = $leads()->selectRaw('source, count(*) as total')->groupBy('source')->pluck('total', 'source');

        $sources = $visitorsBySource->keys()->merge($leadsBySource->keys())->unique()
            ->map(fn ($source) => [
                'source'   => $source,
                'ai'       => in_array($source, self::AI_SOURCES, true),
                'visitors' => (int) ($visitorsBySource[$source] ?? 0),
                'leads'    => (int) ($leadsBySource[$source] ?? 0),
            ])
            ->sortByDesc(fn ($row) => [$row['visitors'], $row['leads']])->values();

        $terms = fn () => DB::table('web_searches')->where('search_date', '>=', $date)
            ->selectRaw('term, count(*) as times, max(results) as results')->groupBy('term')->orderByDesc('times')->orderBy('term');

        return [
            'from'       => $from,
            // The browser counts one person once a day, so a range adds its days together.
            'visitors'   => (int) $visits()->selectRaw('count(distinct visitor) as total')->value('total'),
            'views'      => $visits()->count(),
            'ai'         => (int) $sources->where('ai', true)->sum('visitors'),
            'leads'      => $leads()->count(),
            'trend'      => self::trend(max($days, 14)),
            'sources'    => $sources,
            'devices'    => $visits()->selectRaw('device, count(distinct visitor) as total')->groupBy('device')->pluck('total', 'device'),
            'pages'      => self::pages($visits()),
            'products'   => self::products($visits(), $leads()),
            'searches'   => $terms()->limit(15)->get(),
            'unfound'    => $terms()->having('results', '=', 0)->limit(15)->get(),
            'searchCount' => DB::table('web_searches')->where('search_date', '>=', $date)->count(),
            'crawlers'   => DB::table('web_bot_hits')->where('hit_date', '>=', $date)
                ->selectRaw('bot, kind, count(*) as hits, max(created_at) as last_seen')
                ->groupBy('bot', 'kind')->orderByDesc('hits')->limit(30)->get(),
            'crawlerKinds' => DB::table('web_bot_hits')->where('hit_date', '>=', $date)
                ->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind'),
            'clicks'     => WebsiteClick::where('created_at', '>=', $from)
                ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
        ];
    }

    /** One entry per day, including the days nobody came. */
    private static function trend(int $days): array
    {
        $from = today()->subDays($days - 1);
        $rows = DB::table('web_visits')->where('visit_date', '>=', $from->toDateString())
            ->selectRaw('visit_date, count(distinct visitor) as visitors, count(*) as views')
            ->groupBy('visit_date')->get()
            ->keyBy(fn ($row) => substr((string) $row->visit_date, 0, 10));

        return array_map(function ($offset) use ($from, $rows) {
            $day = Carbon::parse($from)->addDays($offset);
            $row = $rows[$day->toDateString()] ?? null;

            return ['label' => $day->format('d M'), 'visitors' => (int) ($row->visitors ?? 0), 'views' => (int) ($row->views ?? 0)];
        }, range(0, $days - 1));
    }

    private static function pages($visits): array
    {
        $rows = $visits->selectRaw('route, item_id, min(path) as path, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('route', 'item_id')->orderByDesc('views')->limit(15)->get();
        $names = self::names($rows->pluck('item_id')->filter()->all());

        return $rows->map(fn ($row) => [
            'name'     => $row->item_id
                ? ($names[$row->item_id ?? ''] ?? 'Removed item')
                : (Seo::PAGES[$row->route ?? '']['label'] ?? $row->path),
            'path'     => $row->path,
            'views'    => (int) $row->views,
            'visitors' => (int) $row->visitors,
        ])->all();
    }

    private static function products($visits, $leads): array
    {
        $rows = $visits->where('route', 'products.show')->whereNotNull('item_id')
            ->selectRaw('item_id, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('item_id')->orderByDesc('views')->limit(10)->get();
        $asked = $leads->whereNotNull('product_id')->selectRaw('product_id, count(*) as total')->groupBy('product_id')->pluck('total', 'product_id');
        $names = self::names($rows->pluck('item_id')->all());

        return $rows->map(fn ($row) => [
            'name'     => $names[$row->item_id ?? ''] ?? 'Removed item',
            'views'    => (int) $row->views,
            'visitors' => (int) $row->visitors,
            'leads'    => (int) ($asked[$row->item_id ?? ''] ?? 0),
        ])->all();
    }

    /** Names of website products, events and policy pages by id. */
    private static function names(array $ids): array
    {
        return Frontend::whereIn('id', $ids)->get()
            ->mapWithKeys(fn ($row) => [$row->id => (string) (@$row->data_values->name ?: @$row->data_values->title)])
            ->all();
    }
}
