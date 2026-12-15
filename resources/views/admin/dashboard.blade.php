@extends('admin.layouts.app', ['title' => 'Admin Dashboard'])

@section('panel')
    {{--
        Rearranged 2026-12 — Step 6 of docs/service-and-banking-plan.md.

        Five groups, in the order somebody opens the page wanting them: what we
        have and what is owed, how the month is going, what is waiting for a
        person, the trading, the headcounts.

        Every figure comes from `App\Lib\Dashboard`, which reads the authority
        that owns it rather than recounting — a dashboard that disagrees with
        the report behind it is worse than no dashboard. Every card carries the
        link to that screen.
    --}}

    <div class="d-flex align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1">@lang('Welcome back'), {{ auth('admin')->user()->name }}</h4>
            <p class="text-muted mb-0">{{ now()->format('l, d F Y') }}</p>
        </div>
        <div class="ms-auto d-flex gap-2 flex-wrap">
            @if (adminCan('admin.board.index'))
                <a href="{{ route('admin.board.index') }}" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-speedometer2"></i> @lang('Management Dashboard')
                </a>
            @endif
            <a href="{{ route(\App\Support\OldSales::open() ? 'admin.order.create' : 'admin.ordermerch.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> @lang('New Order')
            </a>
            <a href="{{ route('admin.quotation.create') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-plus"></i> @lang('New Price Offer')
            </a>
            @if (\App\Support\OldSales::open())
                <a href="{{ route('admin.orderpayment.create') }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-cash-coin"></i> @lang('Receive Payment')
                </a>
            @endif
        </div>
    </div>

    {{-- ------------------------------------------------- what needs a person --}}
    @if (count($board['attention']))
        <div class="section-title">@lang('Needs you')</div>

        <div class="list-group mb-4">
            @foreach ($board['attention'] as $item)
                <{{ $item['url'] ? 'a' : 'div' }} @if ($item['url']) href="{{ $item['url'] }}" @endif
                    class="list-group-item list-group-item-action d-flex gap-3 align-items-center
                           list-group-item-{{ $item['tone'] }}">
                    <i class="bi {{ $item['icon'] }} fs-5"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $item['what'] }}</div>
                        <small class="d-block">{{ $item['why'] }}</small>
                    </div>
                    @if ($item['url'])
                        <i class="bi bi-arrow-right-short fs-4"></i>
                    @endif
                </{{ $item['url'] ? 'a' : 'div' }}>
            @endforeach
        </div>
    @else
        <div class="alert alert-success d-flex gap-2 mb-4">
            <i class="bi bi-check2-circle"></i>
            <div>@lang('Nothing is waiting for a decision, the books balance, and every account is reconciled.')</div>
        </div>
    @endif

    {{-- ---------------------------------------------------------- the money --}}
    <div class="section-title">@lang('Money')</div>

    <div class="stat-grid">
        @foreach ($board['money'] as $card)
            <x-stat-card :label="$card['label']" :value="$card['value']" :money="$card['money']"
                         :tone="$card['tone']" :icon="$card['icon']" :url="$card['url']" :hint="$card['hint']" />
        @endforeach
    </div>

    {{-- ----------------------------------------------------- how it is going --}}
    <div class="section-title">
        {{ $board['month']['label'] }}
        <small class="text-muted fw-normal">@lang('against') {{ $board['month']['previous'] }}</small>
    </div>

    <div class="stat-grid">
        @foreach ($board['month']['cards'] as $card)
            <x-stat-card :label="$card['label']" :value="$card['value']" :money="$card['money']"
                         :tone="$card['tone']" :icon="$card['icon']" :url="$card['url']" :hint="$card['hint']" />
        @endforeach
    </div>

    {{-- ------------------------------------------------------- the pictures --}}
    @php
        $viz = $board['charts'];
        $sym = gs('cur_sym');
        // One ordinal blue ramp, light -> dark with age. Validated against this
        // theme's own surfaces; see the `.viz` block in theme.css for why these
        // are not --brand.
        $ageTones = ['var(--viz-age-1)', 'var(--viz-age-2)', 'var(--viz-age-3)', 'var(--viz-age-4)', 'var(--viz-age-5)'];
        $ageMax = collect($viz['ageing']['buckets'])->max('amount') ?: 1;
        $expenseMax = collect($viz['expense']['rows'])->max('amount') ?: 1;
    @endphp

    <div class="section-title">@lang('How it is going')</div>

    <div class="panel-grid panel-grid--wide viz mb-3">

        {{-- Trend: two measures, same unit, ONE axis. Never a second scale. --}}
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Invoiced and collected')</h6>
                <span class="panel__sub">@lang('last 12 months')</span>
                @if ($board['month']['cards'][0]['url'])
                    <a class="panel__link" href="{{ $board['month']['cards'][0]['url'] }}">@lang('Orders')</a>
                @endif
            </div>
            <div class="viz-legend">
                <span class="viz-legend__item">
                    <span class="viz-legend__swatch" style="background: var(--viz-1)"></span>@lang('Invoiced')
                </span>
                <span class="viz-legend__item">
                    <span class="viz-legend__swatch" style="background: var(--viz-2)"></span>@lang('Collected')
                </span>
            </div>
            <div class="panel__body">
                <div id="trendChart" style="min-height: 268px"></div>
            </div>
        </div>

        {{-- Ageing: ordered bands, so the bars keep their order and take an
             ordinal ramp rather than eight identities. Plain HTML — it needs no
             plotting library, and it still prints. --}}
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('How old the money owed to us is')</h6>
                @if ($viz['ageing']['url'])
                    <a class="panel__link" href="{{ $viz['ageing']['url'] }}">@lang('Customers')</a>
                @endif
            </div>
            <div class="panel__body">
                @if ($viz['ageing']['total'] <= 0.009)
                    <div class="panel__empty">@lang('Nothing is outstanding.')</div>
                @else
                    @if ($viz['ageing']['invoiced'] > 0.009)
                        <div class="rank-list">
                            @foreach ($viz['ageing']['buckets'] as $i => $bucket)
                                <div class="rank-row">
                                    <span class="rank-row__name">{{ __($bucket['label']) }}</span>
                                    <span class="rank-row__value">{{ $sym }}{{ showAmount($bucket['amount']) }}</span>
                                    <span class="rank-row__track">
                                        <span class="rank-row__fill"
                                              style="width: {{ max(0, round($bucket['amount'] / $ageMax * 100, 1)) }}%;
                                                     background: {{ $ageTones[min($i + 1, 4)] }}"></span>
                                    </span>
                                    @if ($bucket['orders'])
                                        <span class="rank-row__note">{{ $bucket['orders'] }} @lang('invoice(s)')</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="panel__empty">@lang('No invoice is outstanding.')</div>
                    @endif

                    {{-- Stated, not plotted. See the note in Dashboard::ageing(). --}}
                    @if ($viz['ageing']['opening'] > 0.009)
                        <div class="ageing-carry">
                            <div>
                                <span class="ageing-carry__label">@lang('Brought forward')</span>
                                <span class="ageing-carry__note">
                                    @lang('carried in from before the books — no invoice behind it, so no age')
                                </span>
                            </div>
                            <div class="ageing-carry__value">
                                {{ $sym }}{{ showAmount($viz['ageing']['opening']) }}
                                <span class="ageing-carry__share">{{ $viz['ageing']['opening_share'] }}% @lang('of the total')</span>
                            </div>
                        </div>
                    @endif

                    <p class="text-muted small mb-0 mt-3">
                        @lang('Adds up to') <strong>{{ $sym }}{{ showAmount($viz['ageing']['total']) }}</strong>,
                        @lang('the same figure as the card above.')
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- ----------------------------------------------------------- the lists --}}
    <div class="section-title">@lang('Who owes, who buys, what sells')</div>

    <div class="panel-grid viz">

        @foreach ([
            ['due', 'Customers who owe us most', 'Oldest', 'admin.customers.all', 'Customers'],
            ['customers', 'Customers who bought most', null, 'admin.order.index', 'Orders'],
            ['owed', 'Suppliers we owe most', null, 'admin.suppliers.all', 'Suppliers'],
            ['products', 'Products that sold most', null, 'admin.product.index', 'Products'],
        ] as [$key, $title, $thirdColumn, $route, $linkText])
            <div class="panel">
                <div class="panel__head">
                    <h6 class="panel__title">@lang($title)</h6>
                    @if ($key === 'customers' || $key === 'products')
                        <span class="panel__sub">{{ now()->format('Y') }}</span>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has($route) && adminCan($route))
                        <a class="panel__link" href="{{ route($route) }}">@lang($linkText)</a>
                    @endif
                </div>
                <div class="panel__body">
                    @if (!count($board['lists'][$key]))
                        <div class="panel__empty">@lang('Nothing to show yet.')</div>
                    @else
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('Name')</th>
                                    <th scope="col" class="mini-table__num">@lang('Amount')</th>
                                    @if ($thirdColumn)
                                        <th scope="col" class="mini-table__age">@lang($thirdColumn)</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($board['lists'][$key] as $row)
                                    <tr>
                                        <td>
                                            @if ($row['url'])
                                                <a class="mini-table__name" href="{{ $row['url'] }}">{{ $row['name'] }}</a>
                                            @else
                                                <span class="mini-table__name">{{ $row['name'] }}</span>
                                            @endif
                                            @if ($row['detail'])
                                                <span class="mini-table__sub">{{ $row['detail'] }}</span>
                                            @endif
                                        </td>
                                        <td class="mini-table__num">{{ $sym }}{{ showAmount($row['amount']) }}</td>
                                        @if ($thirdColumn)
                                            {{-- The age of the oldest invoice still unpaid. A dash
                                                 means the balance is all brought forward, so there is
                                                 no invoice to be late. --}}
                                            <td class="mini-table__age">
                                                {{ $row['days'] !== null ? $row['days'] . ' ' . __('days') : '—' }}
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        @endforeach

        {{-- Where the money goes. Ranked bars on one baseline, one hue: the
             reader has to compare and rank these, which a donut cannot do. --}}
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Where the money goes')</h6>
                <span class="panel__sub">{{ $viz['expense']['label'] }}</span>
                @if ($viz['expense']['url'])
                    <a class="panel__link" href="{{ $viz['expense']['url'] }}">@lang('Operating cost')</a>
                @endif
            </div>
            <div class="panel__body">
                @if (!count($viz['expense']['rows']))
                    <div class="panel__empty">@lang('Nothing has been spent this year.')</div>
                @else
                    <div class="rank-list">
                        @foreach ($viz['expense']['rows'] as $row)
                            <div class="rank-row">
                                <span class="rank-row__name">{{ $row['label'] }}</span>
                                <span class="rank-row__value">{{ $sym }}{{ showAmount($row['amount']) }}</span>
                                <span class="rank-row__track">
                                    <span class="rank-row__fill"
                                          style="width: {{ max(0, round($row['amount'] / $expenseMax * 100, 1)) }}%;
                                                 background: var(--viz-2)"></span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-muted small mb-0 mt-3">
                        @lang('Total') <strong>{{ $sym }}{{ showAmount($viz['expense']['total']) }}</strong>
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- -------------------------------------------------------- the trading --}}
    <div class="section-title">@lang('Trading')</div>

    <div class="stat-grid">
        @foreach ($board['trading'] as $card)
            <x-stat-card :label="$card['label']" :value="$card['value']" :money="$card['money']"
                         :tone="$card['tone']" :icon="$card['icon']" :url="$card['url']" :hint="$card['hint']" />
        @endforeach
    </div>

    {{-- --------------------------------------------------------- the people --}}
    <div class="section-title">@lang('People')</div>

    <div class="stat-grid">
        @foreach ($board['people'] as $card)
            <x-stat-card :label="$card['label']" :value="$card['value']" :money="$card['money']"
                         :tone="$card['tone']" :icon="$card['icon']" :url="$card['url']" :hint="$card['hint']" />
        @endforeach
    </div>

    <p class="text-muted small mt-4 mb-0">
        @lang('Profit and stock are worked out from the full reports and remembered for five minutes.')
        <a href="{{ route('admin.reports.profitloss') }}">@lang('Profit & Loss')</a> ·
        <a href="{{ route('admin.reports.trialbalance') }}">@lang('Trial Balance')</a> ·
        <a href="{{ route('admin.reports.balancesheet') }}">@lang('Balance Sheet')</a>
    </p>
@endsection

@push('script-lib')
    {{-- Already vendored; no CDN, because this runs on a machine in an office. --}}
    <script src="{{ assetv('assets/admin/js/apexcharts.min.js') }}"></script>
@endpush

@push('script')
<script>
    (function () {
        'use strict';

        var el = document.querySelector('#trendChart');
        if (!el || typeof ApexCharts === 'undefined') { return; }

        var months = @json(collect($board['charts']['trend'])->pluck('label'));
        var titles = @json(collect($board['charts']['trend'])->pluck('full'));
        var symbol = @json(gs('cur_sym'));

        // Read the colours off the stylesheet rather than repeating the hexes
        // here, so light and dark come from the one validated place.
        var scope = el.closest('.viz') || document.documentElement;
        var tone = function (name, fallback) {
            return (getComputedStyle(scope).getPropertyValue(name) || '').trim() || fallback;
        };

        var isDark = function () {
            var set = document.documentElement.getAttribute('data-theme');
            return set === 'dark'
                || (set === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        };

        var money = function (value) {
            var n = Number(value) || 0;
            if (Math.abs(n) >= 1e7) { return symbol + (n / 1e7).toFixed(2) + ' Cr'; }
            if (Math.abs(n) >= 1e5) { return symbol + (n / 1e5).toFixed(2) + ' L'; }
            if (Math.abs(n) >= 1e3) { return symbol + (n / 1e3).toFixed(1) + 'k'; }
            return symbol + n.toFixed(0);
        };

        var exact = function (value) {
            return symbol + (Number(value) || 0).toLocaleString(undefined, {
                minimumFractionDigits: 2, maximumFractionDigits: 2
            });
        };

        var chart = new ApexCharts(el, {
            chart: {
                type: 'line',
                height: 268,
                fontFamily: 'inherit',
                toolbar: { show: false },
                animations: { enabled: false },
                background: 'transparent'
            },
            series: [
                { name: @json(__('Invoiced')),  data: @json(collect($board['charts']['trend'])->pluck('sales')->map(fn ($v) => round($v, 2))) },
                { name: @json(__('Collected')), data: @json(collect($board['charts']['trend'])->pluck('collected')->map(fn ($v) => round($v, 2))) }
            ],
            colors: [tone('--viz-1', '#257de0'), tone('--viz-2', '#f47230')],
            stroke: { width: 2, curve: 'straight' },          /* thin marks, no fake smoothing */
            markers: { size: 0, hover: { size: 5 } },
            /* The legend lives in the HTML above, where it can be read by a
               screen reader and does not move when a series is toggled. */
            legend: { show: false },
            dataLabels: { enabled: false },
            grid: {
                borderColor: tone('--viz-grid', '#e7e7e7'),
                strokeDashArray: 0,
                padding: { left: 4, right: 8, top: -6 },
                xaxis: { lines: { show: false } }
            },
            xaxis: {
                categories: months,
                axisBorder: { color: tone('--viz-axis', '#c2c2c2') },
                axisTicks: { color: tone('--viz-axis', '#c2c2c2') },
                labels: { style: { colors: tone('--text-muted', '#6b7280'), fontSize: '11px' } },
                tooltip: { enabled: false }
            },
            /* ONE axis. Both series are taka; a second scale would let the
               chart draw any relationship the eye wanted to see. */
            yaxis: {
                labels: {
                    formatter: money,
                    style: { colors: tone('--text-muted', '#6b7280'), fontSize: '11px' }
                },
                forceNiceScale: true
            },
            tooltip: {
                shared: true,
                intersect: false,
                theme: isDark() ? 'dark' : 'light',
                x: { formatter: function (_v, o) { return titles[o.dataPointIndex] || ''; } },
                y: { formatter: exact }
            }
        });

        chart.render();

        // The theme toggle rewrites the custom properties; re-read them.
        new MutationObserver(function () {
            chart.updateOptions({
                colors: [tone('--viz-1', '#257de0'), tone('--viz-2', '#f47230')],
                grid: { borderColor: tone('--viz-grid', '#e7e7e7') },
                tooltip: { theme: isDark() ? 'dark' : 'light' }
            }, false, false);
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    })();
</script>
@endpush
