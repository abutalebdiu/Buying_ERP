@extends('admin.layouts.app', ['title' => 'Supplier Detail - ' . ($user->company_name ?: $user->name)])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@php
    $sym   = gs('cur_sym');
    $money = fn ($v) => ((float) $v < -0.004 ? '−' : '') . $sym . showAmount(abs((float) $v));
    $qty   = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $day   = fn ($v) => $v ? date('d M Y', strtotime($v)) : '—';

    $bought = $stats['purchases'];
    $paid   = $stats['payments'];
    $ageing = $stats['ageing'];

    $canPurchase  = adminCan('admin.purchase.show');
    $canPay       = adminCan('admin.ordersupplierpayment.create');
    $canProduct   = adminCan('admin.product.show');
    $statementUrl = adminCan('admin.suppliers.statement') ? route('admin.suppliers.statement', $user->id) : null;
@endphp

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- ------------------------------------------------------ the supplier --}}
    <div class="panel mb-3">
        <div class="panel__head">
            <h5 class="panel__title">{{ $user->company_name ?: $user->name }}</h5>
            <span class="badge bg-{{ $user->status == Status::USER_ACTIVE ? 'success' : 'danger' }}">
                {{ $user->status == Status::USER_ACTIVE ? __('Active') : __('Banned') }}
            </span>
        </div>
        <div class="panel__body">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
                @foreach ([
                    'Contact Name'   => $user->name,
                    'Mobile'         => $user->mobile,
                    'Email'          => $user->email,
                    'Address'        => \App\Lib\PartyStatement::address($user),
                    'First Purchase' => $bought['first'] ? $day($bought['first']) : null,
                    'Last Purchase'  => $bought['last'] ? $day($bought['last']) : null,
                ] as $label => $value)
                    <div class="col">
                        <small class="text-muted d-block">@lang($label)</small>
                        <span class="fw-semibold text-break">{{ $value ?: '—' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="stat-grid">
        <x-stat-card label="Current Payable" :value="$stats['payable']" :money="true" icon="bi-cash-coin"
                     :tone="$stats['payable'] > 0.009 ? 'danger' : 'success'" :url="$statementUrl"
                     :hint="$stats['payable'] < -0.009 ? 'the supplier owes us' : 'what we owe them'" />
        <x-stat-card label="Advance Balance" :value="$stats['advance']" :money="true" icon="bi-wallet2" tone="info"
                     hint="not yet used against a purchase" />
        <x-stat-card label="Opening Payable" :value="$stats['opening']" :money="true" icon="bi-journal-arrow-down"
                     tone="neutral" hint="brought forward" />
        <x-stat-card label="Oldest Unpaid Purchase"
                     :value="$stats['oldest'] === null ? '—' : (int) $stats['oldest'] . ' ' . __('days')"
                     icon="bi-hourglass-split" :tone="$stats['oldest'] > 90 ? 'danger' : 'warning'" />
    </div>

    {{-- --------------------------------------------------------- purchases --}}
    <div class="section-title">@lang('Purchase statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Net Purchases" :value="$bought['net']" :money="true" icon="bi-cart-plus" tone="brand"
                     hint="bill total, after returns" />
        <x-stat-card label="Total Purchases" :value="$bought['count']" icon="bi-bag-check" tone="neutral"
                     :hint="$bought['paid'] . ' paid, ' . $bought['open'] . ' unpaid or partial'" />
        <x-stat-card label="Average Purchase" :value="$bought['average'] ?? '—'" :money="$bought['average'] !== null"
                     icon="bi-calculator" tone="info" />
        <x-stat-card label="Discount Received" :value="$bought['discount']" :money="true" icon="bi-tag" tone="success" />
        <x-stat-card label="VAT on Purchases" :value="$bought['vat']" :money="true" icon="bi-percent" tone="neutral" />
        <x-stat-card label="AIT on Purchases" :value="$bought['ait']" :money="true" icon="bi-percent" tone="neutral" />
        <x-stat-card label="Transport Cost" :value="$bought['transport']" :money="true" icon="bi-truck" tone="neutral" />
        <x-stat-card label="Purchase Returns" :value="$bought['returned']" :money="true" icon="bi-arrow-return-left"
                     tone="warning" :hint="$bought['returns'] . ' return(s)'" />
    </div>

    {{-- ---------------------------------------------------------- payments --}}
    <div class="section-title">@lang('Payment statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Cash / Bank Paid" :value="$paid['cash']" :money="true" icon="bi-bank" tone="success" />
        <x-stat-card label="Advance Adjusted" :value="$paid['advance']" :money="true" icon="bi-arrow-left-right" tone="info" />
        <x-stat-card label="VAT Deducted" :value="$paid['vat']" :money="true" icon="bi-scissors" tone="neutral" />
        <x-stat-card label="AIT Deducted" :value="$paid['ait']" :money="true" icon="bi-scissors" tone="neutral" />
        <x-stat-card label="Discount / Other Less" :value="$paid['other']" :money="true" icon="bi-tag" tone="warning" />
        <x-stat-card label="Payments" :value="$paid['count']" icon="bi-list-check" tone="neutral" />
        <x-stat-card label="Last Payment" :value="$day($paid['last'])" icon="bi-calendar-check" tone="neutral" />
    </div>

    {{-- ------------------------------------------------------------- trend --}}
    <div class="section-title">@lang('Month by month')</div>

    <div class="panel-grid panel-grid--wide viz mb-3">
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Purchases and payments')</h6>
                <span class="panel__sub">@lang('last 12 months')</span>
            </div>
            <div class="viz-legend">
                <span class="viz-legend__item">
                    <span class="viz-legend__swatch" style="background: var(--viz-1)"></span>@lang('Net purchases')
                </span>
                <span class="viz-legend__item">
                    <span class="viz-legend__swatch" style="background: var(--viz-2)"></span>@lang('Cash paid')
                </span>
            </div>
            <div class="panel__body">
                <div id="supplierTrendChart" style="min-height: 280px"></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('How old the payable is')</h6>
            </div>
            <div class="panel__body">
                @if (!$ageing || abs($ageing['total']) <= 0.009)
                    <div class="panel__empty">@lang('Nothing is outstanding.')</div>
                @else
                    @php $max = max(1, collect(\App\Lib\Ageing::BANDS)->keys()->map(fn ($k) => $ageing[$k])->max()); @endphp
                    <div class="rank-list">
                        @foreach (\App\Lib\Ageing::BANDS as $key => [$days, $label])
                            <div class="rank-row">
                                <span class="rank-row__name">{{ __($label) }}</span>
                                <span class="rank-row__value">{{ $money($ageing[$key]) }}</span>
                                <span class="rank-row__track">
                                    @if ($ageing[$key] > 0.009)
                                        <span class="rank-row__fill"
                                              style="width: {{ round($ageing[$key] / $max * 100, 1) }}%;
                                                     background: var(--viz-age-{{ $loop->iteration + 1 }})"></span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                    @if (abs($ageing['other']) > 0.009)
                        <div class="ageing-carry">
                            <div>
                                <span class="ageing-carry__label">@lang('Not on an open purchase')</span>
                                <span class="ageing-carry__note">@lang('brought forward, or money the supplier holds')</span>
                            </div>
                            <div class="ageing-carry__value">{{ $money($ageing['other']) }}</div>
                        </div>
                    @endif
                    <p class="text-muted small mb-0 mt-3">
                        @lang('Adds up to') <strong>{{ $money($ageing['total']) }}</strong>
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- ------------------------------------------------------------ recent --}}
    <div class="panel-grid mb-3">
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Recent purchases')</h6>
                <span class="panel__sub">@lang('latest 10')</span>
            </div>
            <div class="panel__body">
                @if (!count($stats['recentPurchases']))
                    <div class="panel__empty">@lang('Nothing to show yet.')</div>
                @else
                    <div class="table-responsive">
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('Invoice')</th>
                                    <th scope="col" class="mini-table__num">@lang('Amount')</th>
                                    <th scope="col" class="mini-table__num">@lang('Due')</th>
                                    <th scope="col" class="mini-table__age">@lang('Status')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stats['recentPurchases'] as $purchase)
                                    @php $number = $purchase->reference_invoice_no ?: $purchase->pid ?: '#' . $purchase->id; @endphp
                                    <tr>
                                        <td>
                                            @if ($canPurchase)
                                                <a class="mini-table__name" href="{{ route('admin.purchase.show', $purchase->id) }}">{{ $number }}</a>
                                            @else
                                                <span class="mini-table__name">{{ $number }}</span>
                                            @endif
                                            <span class="mini-table__sub">{{ $day($purchase->date) }}</span>
                                        </td>
                                        <td class="mini-table__num">{{ $money($purchase->totalamount) }}</td>
                                        <td class="mini-table__num">
                                            {{ $money($purchase->order_due) }}
                                            @if ($canPay && $purchase->order_due > 0.009)
                                                <span class="mini-table__sub">
                                                    <a href="{{ route('admin.ordersupplierpayment.create', ['purchase_id' => $purchase->id]) }}">@lang('Pay')</a>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="mini-table__age">{{ __($purchase->payment_status) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Recent payments')</h6>
                <span class="panel__sub">@lang('latest 10')</span>
                @if ($statementUrl)
                    <a class="panel__link" href="{{ $statementUrl }}">@lang('Statement')</a>
                @endif
            </div>
            <div class="panel__body">
                @if (!count($stats['recentPayments']))
                    <div class="panel__empty">@lang('Nothing to show yet.')</div>
                @else
                    <div class="table-responsive">
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('Payment')</th>
                                    <th scope="col" class="mini-table__num">@lang('Cash / Bank')</th>
                                    <th scope="col" class="mini-table__num">@lang('Total Settled')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stats['recentPayments'] as $line)
                                    <tr>
                                        <td>
                                            <span class="mini-table__name">{{ __($line['type']) }}{{ $line['ref'] ? ' · ' . $line['ref'] : '' }}</span>
                                            <span class="mini-table__sub">
                                                {{ $day($line['date']) }}{{ $line['against'] ? ' · ' . __('Against') . ' ' . $line['against'] : '' }}
                                            </span>
                                        </td>
                                        <td class="mini-table__num">{{ $money($line['cash']) }}</td>
                                        <td class="mini-table__num">{{ $money($line['total']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ------------------------------------------------------ top products --}}
    <div class="panel mb-3">
        <div class="panel__head">
            <h6 class="panel__title">@lang('Top 10 products')</h6>
            <span class="panel__sub">@lang('all time, by amount bought from this supplier')</span>
        </div>
        <div class="panel__body">
            @if (!count($stats['products']))
                <div class="panel__empty">@lang('Nothing has been bought from this supplier yet.')</div>
            @else
                <div class="table-responsive">
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th scope="col">@lang('SL')</th>
                                <th scope="col">@lang('Product')</th>
                                <th scope="col" class="mini-table__num">@lang('Purchases')</th>
                                <th scope="col" class="mini-table__num">@lang('Qty')</th>
                                <th scope="col" class="mini-table__num">@lang('Average Rate')</th>
                                <th scope="col" class="mini-table__num">@lang('Amount')</th>
                                <th scope="col" class="mini-table__num">@lang('Share')</th>
                                <th scope="col" class="mini-table__age">@lang('Last Bought')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stats['products'] as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        @if ($canProduct)
                                            <a class="mini-table__name" href="{{ route('admin.product.show', $row['product']->id) }}">{{ $row['product']->name }}</a>
                                        @else
                                            <span class="mini-table__name">{{ $row['product']->name }}</span>
                                        @endif
                                    </td>
                                    <td class="mini-table__num">{{ $row['purchases'] }}</td>
                                    <td class="mini-table__num">{{ $qty($row['qty']) }}</td>
                                    <td class="mini-table__num">{{ $row['rate'] === null ? '—' : $money($row['rate']) }}</td>
                                    <td class="mini-table__num">{{ $money($row['amount']) }}</td>
                                    <td class="mini-table__num">{{ $row['share'] === null ? '—' : $row['share'] . '%' }}</td>
                                    <td class="mini-table__age">{{ $day($row['last']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- ---------------------------------------------------------- the form --}}
    <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="supplierEdit">
        @include('admin.partials.party_form', ['party' => 'supplier', 'user' => $user])
    </div>

    <x-confirmation-modal />
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.suppliers.all') }}" />
    @if ($statementUrl)
        <a href="{{ $statementUrl }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-text"></i> @lang('Statement')
        </a>
    @endif
    @if (adminCan('admin.suppliers.update'))
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#supplierEdit"
                aria-controls="supplierEdit" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}">
            <i class="bi bi-pencil"></i> @lang('Edit')
        </button>
    @endif
@endpush

@push('script-lib')
    <script src="{{ assetv('assets/admin/js/apexcharts.min.js') }}"></script>
@endpush

@push('script')
<script>
    (function () {
        'use strict';

        // The edit form sits at the foot of the page; bring it into view.
        var edit = document.getElementById('supplierEdit');
        edit.addEventListener('shown.bs.collapse', function () {
            edit.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        var el = document.querySelector('#supplierTrendChart');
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
                { name: @json(__('Net purchases')), data: @json(collect($stats['trend'])->pluck('purchases')) },
                { name: @json(__('Cash paid')),     data: @json(collect($stats['trend'])->pluck('paid')) }
            ],
            colors: [tone('--viz-1', '#257de0'), tone('--viz-2', '#f47230')],
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            legend: { show: false },
            dataLabels: { enabled: false },
            grid: { borderColor: tone('--viz-grid', '#e7e7e7') },
            xaxis: { categories: @json(collect($stats['trend'])->pluck('label')), labels: axisText() },
            yaxis: {
                forceNiceScale: true,
                labels: Object.assign(axisText(), {
                    formatter: function (v) { return symbol + Math.round(v).toLocaleString(); }
                })
            },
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
