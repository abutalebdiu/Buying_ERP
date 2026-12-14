@extends('admin.layouts.app', ['title' => 'Product Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@php
    $sym   = gs('cur_sym');
    $money = fn ($v) => ((float) $v < -0.004 ? '−' : '') . $sym . showAmount(abs((float) $v));
    $qty   = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $day   = fn ($v) => $v ? date('d M Y', strtotime($v)) : '—';

    $sales     = $stats['sales'];
    $purchases = $stats['purchases'];

    $canOrder    = adminCan('admin.order.show');
    $canPurchase = adminCan('admin.purchase.show');
    $canCustomer = adminCan('admin.customers.detail');
    $canSupplier = adminCan('admin.suppliers.detail');
@endphp

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- ------------------------------------------------------- the product --}}
    <div class="panel mb-3">
        <div class="panel__head">
            <h5 class="panel__title">{{ $product->name }}</h5>
            <span class="badge bg-{{ $product->status === 'Active' ? 'success' : 'secondary' }}">{{ $product->status }}</span>
        </div>
        <div class="panel__body d-flex flex-column flex-md-row gap-3">
            <div class="flex-shrink-0 text-center">
                @if ($product->imageUrl())
                    <a href="{{ $product->imageUrl() }}" target="_blank" rel="noopener">
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="img-thumbnail"
                             style="width: 180px; height: 180px; object-fit: contain">
                    </a>
                @else
                    <div class="img-thumbnail d-flex flex-column align-items-center justify-content-center text-muted"
                         style="width: 180px; height: 180px">
                        <i class="bi bi-image fs-1"></i>
                        <small>@lang('No picture')</small>
                    </div>
                @endif
            </div>
            <div class="row row-cols-2 row-cols-lg-4 g-3 flex-grow-1 align-content-start">
                @foreach ([
                    'Code No'        => $product->code,
                    'Category'       => $product->category?->name,
                    'Brand'          => $product->brand?->name,
                    'Origin'         => $product->country?->name,
                    'Purchase Price' => $product->purchase_price !== null ? $money($product->purchase_price) : null,
                    'Sale Price'     => $product->sale_price !== null ? $money($product->sale_price) : null,
                    'Added By'       => $product->entryuser?->name,
                    'Added On'       => $product->created_at ? $day($product->created_at) : null,
                ] as $label => $value)
                    <div class="col">
                        <small class="text-muted d-block">@lang($label)</small>
                        <span class="fw-semibold">{{ $value ?: '—' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="stat-grid">
        <x-stat-card label="Current Stock" :value="$qty($stats['stock'])" icon="bi-boxes"
                     :tone="$stats['stock'] > 0 ? 'success' : 'danger'" />
        <x-stat-card label="Stock Value" :value="$stats['stock_value']" :money="true" icon="bi-safe"
                     tone="neutral" hint="at cost, FIFO" />
        <x-stat-card label="Gross Profit" :value="$sales['profit']" :money="true" icon="bi-graph-up-arrow"
                     :tone="$sales['profit'] < 0 ? 'danger' : 'success'" hint="all time" />
        <x-stat-card label="Profit Margin" :value="$sales['margin'] === null ? '—' : $sales['margin'] . '%'"
                     icon="bi-percent" tone="info" hint="of net sales" />
    </div>

    {{-- ------------------------------------------------------------- sales --}}
    <div class="section-title">@lang('Sales statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Net Sales" :value="$sales['amount']" :money="true" icon="bi-cash-stack"
                     tone="brand" hint="after returns, without VAT and AIT" />
        <x-stat-card label="Quantity Sold" :value="$qty($sales['qty'])" icon="bi-bag-check"
                     tone="brand" hint="after returns" />
        <x-stat-card label="Sale Invoices" :value="$sales['invoices']" icon="bi-receipt" tone="neutral" />
        <x-stat-card label="Clients" :value="$sales['clients']" icon="bi-people" tone="neutral" />
        <x-stat-card label="Average Sale Rate" :value="$sales['average'] ?? '—'" :money="$sales['average'] !== null"
                     icon="bi-tag" tone="info" hint="per unit" />
        <x-stat-card label="Cost of Goods Sold" :value="$sales['cost']" :money="true" icon="bi-calculator" tone="neutral" />
        <x-stat-card label="Sales Returns" :value="$sales['returned']" :money="true" icon="bi-arrow-counterclockwise"
                     tone="warning" :hint="$qty($sales['return_qty']) . ' returned'" />
        <x-stat-card label="Last Sold" :value="$day($sales['last'])" icon="bi-calendar-check" tone="neutral" />
    </div>

    {{-- --------------------------------------------------------- purchases --}}
    <div class="section-title">@lang('Purchase statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Net Purchases" :value="$purchases['amount']" :money="true" icon="bi-cart-plus"
                     tone="warning" hint="line value, after returns" />
        <x-stat-card label="Quantity Purchased" :value="$qty($purchases['qty'])" icon="bi-box-seam"
                     tone="warning" hint="after returns" />
        <x-stat-card label="Purchase Invoices" :value="$purchases['invoices']" icon="bi-receipt-cutoff" tone="neutral" />
        <x-stat-card label="Suppliers" :value="$purchases['suppliers']" icon="bi-truck" tone="neutral" />
        <x-stat-card label="Average Purchase Rate" :value="$purchases['average'] ?? '—'"
                     :money="$purchases['average'] !== null" icon="bi-tag" tone="info" hint="per unit" />
        <x-stat-card label="Purchase Returns" :value="$purchases['returned']" :money="true"
                     icon="bi-arrow-return-left" tone="danger" :hint="$qty($purchases['return_qty']) . ' returned'" />
        <x-stat-card label="Last Purchased" :value="$day($purchases['last'])" icon="bi-calendar-plus" tone="neutral" />
    </div>

    {{-- ------------------------------------------------------------- trend --}}
    <div class="section-title">@lang('Month by month')</div>

    <div class="panel viz mb-3">
        <div class="panel__head">
            <h6 class="panel__title">@lang('Sales and purchases')</h6>
            <span class="panel__sub">@lang('last 12 months, after returns')</span>
        </div>
        <div class="viz-legend">
            <span class="viz-legend__item">
                <span class="viz-legend__swatch" style="background: var(--viz-1)"></span>@lang('Sales')
            </span>
            <span class="viz-legend__item">
                <span class="viz-legend__swatch" style="background: var(--viz-2)"></span>@lang('Purchases')
            </span>
        </div>
        <div class="panel__body">
            <div id="productTrendChart" style="min-height: 280px"></div>
        </div>
    </div>

    {{-- ------------------------------------------------------------ recent --}}
    <div class="panel-grid mb-3">
        @foreach ([
            ['Recent sales', 'Client', $stats['recentSales'], 'admin.order.show', $canOrder, 'admin.customers.detail', $canCustomer],
            ['Recent purchases', 'Supplier', $stats['recentPurchases'], 'admin.purchase.show', $canPurchase, 'admin.suppliers.detail', $canSupplier],
        ] as [$title, $partyHead, $rows, $docRoute, $docAllowed, $partyRoute, $partyAllowed])
            <div class="panel">
                <div class="panel__head">
                    <h6 class="panel__title">@lang($title)</h6>
                    <span class="panel__sub">@lang('latest 10')</span>
                </div>
                <div class="panel__body">
                    @if (!count($rows))
                        <div class="panel__empty">@lang('Nothing to show yet.')</div>
                    @else
                        <div class="table-responsive">
                            <table class="mini-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang($partyHead)</th>
                                        <th scope="col" class="mini-table__num">@lang('Qty')</th>
                                        <th scope="col" class="mini-table__num">@lang('Rate')</th>
                                        <th scope="col" class="mini-table__num">@lang('Amount')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        @php $name = $row['party']?->company_name ?: $row['party']?->name ?: '—'; @endphp
                                        <tr>
                                            <td>
                                                @if ($row['party'] && $partyAllowed)
                                                    <a class="mini-table__name" href="{{ route($partyRoute, $row['party_id']) }}">{{ $name }}</a>
                                                @else
                                                    <span class="mini-table__name">{{ $name }}</span>
                                                @endif
                                                <span class="mini-table__sub">
                                                    @if ($docAllowed)
                                                        <a href="{{ route($docRoute, $row['document_id']) }}">{{ $row['number'] ?: '#' . $row['document_id'] }}</a>
                                                    @else
                                                        {{ $row['number'] ?: '#' . $row['document_id'] }}
                                                    @endif
                                                    · {{ $day($row['date']) }}
                                                </span>
                                            </td>
                                            <td class="mini-table__num">{{ $qty($row['qty']) }}</td>
                                            <td class="mini-table__num">{{ $money($row['price']) }}</td>
                                            <td class="mini-table__num">{{ $money($row['amount']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- ------------------------------------------------------- top clients --}}
    <div class="panel">
        <div class="panel__head">
            <h6 class="panel__title">@lang('Top 10 clients')</h6>
            <span class="panel__sub">@lang('all time, by net sales of this product')</span>
        </div>
        <div class="panel__body">
            @if (!count($stats['clients']))
                <div class="panel__empty">@lang('Nobody has bought this product yet.')</div>
            @else
                <div class="table-responsive">
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th scope="col">@lang('SL')</th>
                                <th scope="col">@lang('Client')</th>
                                <th scope="col">@lang('Mobile')</th>
                                <th scope="col" class="mini-table__num">@lang('Invoices')</th>
                                <th scope="col" class="mini-table__num">@lang('Qty')</th>
                                <th scope="col" class="mini-table__num">@lang('Amount')</th>
                                <th scope="col" class="mini-table__num">@lang('Share')</th>
                                <th scope="col" class="mini-table__age">@lang('Last Bought')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stats['clients'] as $client)
                                @php $name = $client['party']->company_name ?: $client['party']->name; @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        @if ($canCustomer)
                                            <a class="mini-table__name" href="{{ route('admin.customers.detail', $client['party']->id) }}">{{ $name }}</a>
                                        @else
                                            <span class="mini-table__name">{{ $name }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $client['party']->mobile ?: '—' }}</td>
                                    <td class="mini-table__num">{{ $client['invoices'] }}</td>
                                    <td class="mini-table__num">{{ $qty($client['qty']) }}</td>
                                    <td class="mini-table__num">{{ $money($client['amount']) }}</td>
                                    <td class="mini-table__num">{{ $client['share'] === null ? '—' : $client['share'] . '%' }}</td>
                                    <td class="mini-table__age">{{ $day($client['last']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.product.index') }}" />
    @if (adminCan('admin.product.edit'))
        <a href="{{ route('admin.product.edit', $product->id) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> @lang('Edit')
        </a>
    @endif
@endpush

@push('script-lib')
    <script src="{{ assetv('assets/admin/js/apexcharts.min.js') }}"></script>
@endpush

@push('script')
<script>
    (function () {
        'use strict';

        var el = document.querySelector('#productTrendChart');
        if (!el || typeof ApexCharts === 'undefined') { return; }

        var symbol = @json($sym);
        var scope = el.closest('.viz');
        var tone = function (name, fallback) {
            return (getComputedStyle(scope).getPropertyValue(name) || '').trim() || fallback;
        };
        var isDark = function () {
            var set = document.documentElement.getAttribute('data-theme');
            return set === 'dark'
                || (set === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        };
        var exact = function (value) {
            return symbol + (Number(value) || 0).toLocaleString(undefined, {
                minimumFractionDigits: 2, maximumFractionDigits: 2
            });
        };
        var axisText = function () {
            return { style: { colors: tone('--text-muted', '#6b7280'), fontSize: '11px' } };
        };

        var chart = new ApexCharts(el, {
            chart: { type: 'bar', height: 280, fontFamily: 'inherit', toolbar: { show: false },
                     animations: { enabled: false }, background: 'transparent' },
            series: [
                { name: @json(__('Sales')),     data: @json(collect($stats['trend'])->pluck('sales')) },
                { name: @json(__('Purchases')), data: @json(collect($stats['trend'])->pluck('purchases')) }
            ],
            colors: [tone('--viz-1', '#257de0'), tone('--viz-2', '#f47230')],
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            legend: { show: false },
            dataLabels: { enabled: false },
            grid: { borderColor: tone('--viz-grid', '#e7e7e7') },
            xaxis: { categories: @json(collect($stats['trend'])->pluck('label')), labels: axisText() },
            yaxis: Object.assign({ forceNiceScale: true }, {
                labels: Object.assign(axisText(), {
                    formatter: function (v) { return symbol + Math.round(v).toLocaleString(); }
                })
            }),
            tooltip: { shared: true, intersect: false, theme: isDark() ? 'dark' : 'light', y: { formatter: exact } }
        });

        chart.render();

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
