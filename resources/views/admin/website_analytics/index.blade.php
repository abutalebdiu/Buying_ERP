@extends('admin.layouts.app', ['title' => 'Visitor Analytics'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $rangeLabel = __(\App\Lib\WebAnalytics::RANGES[$days]);
        $sourceMax = max(1, (int) $report['sources']->max('visitors'));
    @endphp

    <div class="btn-group mb-3" role="group" aria-label="@lang('Period')">
        @foreach (\App\Lib\WebAnalytics::RANGES as $value => $label)
            <a href="{{ route('admin.websiteanalytics.index', ['days' => $value]) }}"
               class="btn btn-sm {{ $days === $value ? 'btn-primary' : 'btn-outline-primary' }}"
               @if ($days === $value) aria-current="page" @endif>@lang($label)</a>
        @endforeach
    </div>

    <div class="stat-grid">
        <x-stat-card label="Visitors" :value="$report['visitors']" :money="false" tone="primary" icon="bi-people" :hint="__('One person counts once a day')" />
        <x-stat-card label="Page views" :value="$report['views']" :money="false" tone="info" icon="bi-eye" :hint="$rangeLabel" />
        <x-stat-card label="Visitors from AI assistants" :value="$report['ai']" :money="false" tone="warning" icon="bi-stars" :hint="__('ChatGPT, Perplexity, Gemini and others')" />
        <x-stat-card label="Leads" :value="$report['leads']" :money="false" tone="success" icon="bi-person-lines-fill"
                     :url="adminCan('admin.websitelead.index') ? route('admin.websitelead.index') : null" :hint="$rangeLabel" />
    </div>

    <div class="panel-grid viz mb-3">
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Visitors and page views a day')</h6>
                <span class="panel__sub">@lang('last') {{ count($report['trend']) }} @lang('days')</span>
            </div>
            <div class="viz-legend">
                <span class="viz-legend__item"><span class="viz-legend__swatch" style="background: var(--viz-1)"></span>@lang('Visitors')</span>
                <span class="viz-legend__item"><span class="viz-legend__swatch" style="background: var(--viz-2)"></span>@lang('Page views')</span>
            </div>
            <div class="panel__body">
                <div id="visitChart" style="min-height: 268px"></div>
                <details class="small">
                    <summary>@lang('Show as a table')</summary>
                    <div class="table-responsive mt-2" style="max-height: 260px">
                        <table class="mini-table">
                            <thead><tr><th>@lang('Day')</th><th class="mini-table__num">@lang('Visitors')</th><th class="mini-table__num">@lang('Page views')</th></tr></thead>
                            <tbody>
                                @foreach (array_reverse($report['trend']) as $row)
                                    <tr><td>{{ $row['label'] }}</td><td class="mini-table__num">{{ $row['visitors'] }}</td><td class="mini-table__num">{{ $row['views'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </div>
    </div>

    <div class="panel-grid viz mb-3">
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Where visitors come from')</h6>
                <span class="panel__sub">{{ $rangeLabel }}</span>
            </div>
            <div class="panel__body">
                @if (!$report['sources']->count())
                    <div class="panel__empty">@lang('No visits counted yet.')</div>
                @else
                    <div class="rank-list">
                        @foreach ($report['sources'] as $row)
                            <div class="rank-row">
                                <span class="rank-row__name">
                                    {{ $row['source'] }}
                                    @if ($row['ai'])<span class="badge bg-warning text-dark">AI</span>@endif
                                </span>
                                <span class="rank-row__value">{{ $row['visitors'] }} @lang('visitors') · {{ $row['leads'] }} @lang('leads')</span>
                                <span class="rank-row__track">
                                    <span class="rank-row__fill" style="width: {{ round($row['visitors'] / $sourceMax * 100, 1) }}%"></span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Contact clicks and devices')</h6>
                <span class="panel__sub">{{ $rangeLabel }}</span>
            </div>
            <div class="panel__body">
                <table class="mini-table">
                    <tbody>
                        @foreach (\App\Models\Website\WebsiteClick::TYPES as $type => $label)
                            <tr><td>@lang($label) @lang('clicks')</td><td class="mini-table__num">{{ $report['clicks'][$type] ?? 0 }}</td></tr>
                        @endforeach
                        @foreach (['Mobile', 'Desktop'] as $device)
                            <tr><td>@lang($device) @lang('visitors')</td><td class="mini-table__num">{{ $report['devices'][$device] ?? 0 }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel-grid mb-3">
        <div class="panel">
            <div class="panel__head"><h6 class="panel__title">@lang('Most viewed pages')</h6><span class="panel__sub">{{ $rangeLabel }}</span></div>
            <div class="panel__body">
                @if (!$report['pages'])
                    <div class="panel__empty">@lang('No visits counted yet.')</div>
                @else
                    <table class="mini-table">
                        <thead><tr><th>@lang('Page')</th><th class="mini-table__num">@lang('Views')</th><th class="mini-table__num">@lang('Visitors')</th></tr></thead>
                        <tbody>
                            @foreach ($report['pages'] as $row)
                                <tr>
                                    <td><span class="mini-table__name">{{ $row['name'] }}</span><span class="mini-table__sub">{{ $row['path'] }}</span></td>
                                    <td class="mini-table__num">{{ $row['views'] }}</td>
                                    <td class="mini-table__num">{{ $row['visitors'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="panel">
            <div class="panel__head"><h6 class="panel__title">@lang('Most viewed products')</h6><span class="panel__sub">{{ $rangeLabel }}</span></div>
            <div class="panel__body">
                @if (!$report['products'])
                    <div class="panel__empty">@lang('No product has been viewed yet.')</div>
                @else
                    <table class="mini-table">
                        <thead><tr><th>@lang('Product')</th><th class="mini-table__num">@lang('Views')</th><th class="mini-table__num">@lang('Visitors')</th><th class="mini-table__num">@lang('Leads')</th></tr></thead>
                        <tbody>
                            @foreach ($report['products'] as $row)
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td class="mini-table__num">{{ $row['views'] }}</td>
                                    <td class="mini-table__num">{{ $row['visitors'] }}</td>
                                    <td class="mini-table__num">{{ $row['leads'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    <div class="panel-grid mb-3">
        @foreach ([['searches', 'What visitors search for', 'Nobody has searched yet.'], ['unfound', 'Searches that found nothing', 'Every search found something.']] as [$key, $title, $empty])
            <div class="panel">
                <div class="panel__head">
                    <h6 class="panel__title">@lang($title)</h6>
                    <span class="panel__sub">{{ $rangeLabel }}@if ($key === 'searches') · {{ $report['searchCount'] }} @lang('searches')@endif</span>
                </div>
                <div class="panel__body">
                    @if (!count($report[$key]))
                        <div class="panel__empty">@lang($empty)</div>
                    @else
                        <table class="mini-table">
                            <thead><tr><th>@lang('Searched for')</th><th class="mini-table__num">@lang('Times')</th><th class="mini-table__num">@lang('Products found')</th></tr></thead>
                            <tbody>
                                @foreach ($report[$key] as $row)
                                    <tr><td class="text-break">{{ $row->term }}</td><td class="mini-table__num">{{ $row->times }}</td><td class="mini-table__num">{{ $row->results }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="panel-grid mb-3">
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Search engines and AI crawlers')</h6>
                <span class="panel__sub">{{ $rangeLabel }} · @lang('not included in the visitor figures')</span>
            </div>
            <div class="panel__body">
                <div class="d-flex flex-wrap gap-4 mb-3">
                    @foreach (\App\Lib\Crawlers::KINDS as $kind => $label)
                        <div><span class="fw-bold fs-5">{{ $report['crawlerKinds'][$kind] ?? 0 }}</span> @lang($label)</div>
                    @endforeach
                </div>
                @if (!$report['crawlers']->count())
                    <div class="panel__empty">@lang('No crawler has visited yet.')</div>
                @else
                    <div class="table-responsive">
                        <table class="mini-table">
                            <thead><tr><th>@lang('Name')</th><th>@lang('Kind')</th><th class="mini-table__num">@lang('Pages read')</th><th class="mini-table__num">@lang('Last seen')</th></tr></thead>
                            <tbody>
                                @foreach ($report['crawlers'] as $row)
                                    <tr>
                                        <td>{{ $row->bot }}</td>
                                        <td>@lang(\App\Lib\Crawlers::KINDS[$row->kind ?? ''] ?? $row->kind)</td>
                                        <td class="mini-table__num">{{ $row->hits }}</td>
                                        <td class="mini-table__num">{{ showDateTime($row->last_seen) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <p class="text-muted small mb-0">
        @lang('Counted by this website itself; signed-in staff are left out and no IP address is stored. The words people type into Google appear only in Google Search Console. A visit from an app that sends no referrer shows as Direct.')
    </p>
    </div>
@endsection

@push('script-lib')
    <script src="{{ assetv('assets/admin/js/apexcharts.min.js') }}"></script>
@endpush

@push('script')
<script>
    (function () {
        'use strict';

        var el = document.querySelector('#visitChart');
        if (!el || typeof ApexCharts === 'undefined') { return; }

        // Colours come from the stylesheet, which holds the light and dark steps.
        var scope = el.closest('.viz') || document.documentElement;
        var tone = function (name, fallback) {
            return (getComputedStyle(scope).getPropertyValue(name) || '').trim() || fallback;
        };
        var theme = document.documentElement.getAttribute('data-theme');
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        var muted = { colors: tone('--text-muted', '#6b7280'), fontSize: '11px' };

        new ApexCharts(el, {
            chart: { type: 'line', height: 268, fontFamily: 'inherit', toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: false }, background: 'transparent' },
            series: [
                { name: @json(__('Visitors')), data: @json(array_column($report['trend'], 'visitors')) },
                { name: @json(__('Page views')), data: @json(array_column($report['trend'], 'views')) }
            ],
            colors: [tone('--viz-1', '#257de0'), tone('--viz-2', '#f47230')],
            stroke: { width: 2, curve: 'straight' },
            markers: { size: 0, hover: { size: 5 } },
            legend: { show: false },
            dataLabels: { enabled: false },
            grid: { borderColor: tone('--viz-grid', '#e7e7e7'), padding: { left: 4, right: 8, top: -6 } },
            xaxis: {
                categories: @json(array_column($report['trend'], 'label')),
                tickAmount: 10,
                axisBorder: { color: tone('--viz-axis', '#c2c2c2') },
                axisTicks: { show: false },
                labels: { style: muted, rotate: 0, hideOverlappingLabels: true },
                tooltip: { enabled: false }
            },
            // Both are counts, so they share one axis.
            yaxis: { min: 0, forceNiceScale: true, labels: { style: muted, formatter: function (v) { return Math.round(v); } } },
            tooltip: { shared: true, intersect: false, theme: dark ? 'dark' : 'light' }
        }).render();
    })();
</script>
@endpush
