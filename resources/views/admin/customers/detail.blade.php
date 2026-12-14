@extends('admin.layouts.app', ['title' => 'Customer Detail - ' . ($user->company_name ?: $user->name)])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@php
    $sym   = gs('cur_sym');
    $money = fn ($v) => ((float) $v < -0.004 ? '−' : '') . $sym . showAmount(abs((float) $v));
    $qty   = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $day   = fn ($v) => $v ? date('d M Y', strtotime($v)) : '—';

    $sales   = $stats['sales'];
    $paid    = $stats['collections'];
    $service = $stats['service'];
    $ageing  = $stats['ageing'];

    $canOrder   = adminCan('admin.order.show');
    $canPay     = adminCan('admin.orderpayment.create');
    $canProduct = adminCan('admin.product.show');
    $ledgerUrl  = adminCan('admin.customers.ledger') ? route('admin.customers.ledger', $user->id) : null;
@endphp

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- ------------------------------------------------------ the customer --}}
    <div class="panel mb-3">
        <div class="panel__head">
            <h5 class="panel__title">{{ $user->company_name ?: $user->name }}</h5>
            <span class="badge bg-{{ $user->status == Status::USER_ACTIVE ? 'success' : 'danger' }}">
                {{ $user->status == Status::USER_ACTIVE ? __('Active') : __('Banned') }}
            </span>
        </div>
        <div class="panel__body">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                @foreach ([
                    'Contact Name' => $user->name,
                    'Mobile'       => $user->mobile,
                    'Email'        => $user->email,
                    'Address'      => is_string($user->address) ? $user->address : $user->getRawOriginal('address'),
                    'Short Form'   => $user->short_company_name,
                    'Subscription' => $user->subscribe === 'Yes' ? $user->term . ' · ' . $money($user->amount) : 'No',
                    'First Order'  => $sales['first'] ? $day($sales['first']) : null,
                    'Last Order'   => $sales['last'] ? $day($sales['last']) : null,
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
        <x-stat-card label="Current Due" :value="$stats['receivable']" :money="true" icon="bi-cash-coin"
                     :tone="$stats['receivable'] > 0.009 ? 'danger' : 'success'" :url="$ledgerUrl"
                     :hint="$stats['receivable'] < -0.009 ? 'the customer is in credit' : 'what they owe us'" />
        <x-stat-card label="Advance Balance" :value="$stats['advance']" :money="true" icon="bi-wallet2" tone="info"
                     hint="not yet used against an order" />
        <x-stat-card label="Opening Due" :value="$stats['opening']" :money="true" icon="bi-journal-arrow-down"
                     tone="neutral" hint="brought forward" />
        <x-stat-card label="Oldest Unpaid Invoice"
                     :value="$stats['oldest'] === null ? '—' : (int) $stats['oldest'] . ' ' . __('days')"
                     icon="bi-hourglass-split" :tone="$stats['oldest'] > 90 ? 'danger' : 'warning'" />
    </div>

    {{-- ------------------------------------------------------------- sales --}}
    <div class="section-title">@lang('Sales statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Net Sales" :value="$sales['net']" :money="true" icon="bi-cash-stack" tone="brand"
                     hint="after returns, without VAT and AIT" />
        <x-stat-card label="Total Billed" :value="$sales['billed']" :money="true" icon="bi-receipt" tone="brand"
                     hint="after returns, with VAT and AIT" />
        <x-stat-card label="Total Orders" :value="$sales['orders']" icon="bi-bag-check" tone="neutral"
                     :hint="$sales['paid'] . ' paid, ' . $sales['open'] . ' unpaid or partial'" />
        <x-stat-card label="Average Order" :value="$sales['average'] ?? '—'" :money="$sales['average'] !== null"
                     icon="bi-calculator" tone="info" />
        <x-stat-card label="Gross Profit" :value="$sales['profit']" :money="true" icon="bi-graph-up-arrow"
                     :tone="$sales['profit'] < 0 ? 'danger' : 'success'" hint="net sales less cost of goods" />
        <x-stat-card label="Profit Margin" :value="$sales['margin'] === null ? '—' : $sales['margin'] . '%'"
                     icon="bi-percent" tone="info" hint="of net sales" />
        <x-stat-card label="Sales Returns" :value="$sales['returned']" :money="true" icon="bi-arrow-counterclockwise"
                     tone="warning" :hint="$sales['returns'] . ' return(s)'" />
    </div>

    {{-- ------------------------------------------------------- collections --}}
    <div class="section-title">@lang('Payment statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Cash / Bank Received" :value="$paid['cash']" :money="true" icon="bi-bank" tone="success" />
        <x-stat-card label="Advance Adjusted" :value="$paid['advance']" :money="true" icon="bi-arrow-left-right" tone="info" />
        <x-stat-card label="VAT Deducted" :value="$paid['vat']" :money="true" icon="bi-scissors" tone="neutral" />
        <x-stat-card label="AIT Deducted" :value="$paid['ait']" :money="true" icon="bi-scissors" tone="neutral" />
        <x-stat-card label="Discount / Other Less" :value="$paid['other']" :money="true" icon="bi-tag" tone="warning" />
        <x-stat-card label="Payments" :value="$paid['count']" icon="bi-list-check" tone="neutral" />
        <x-stat-card label="Last Payment" :value="$day($paid['last'])" icon="bi-calendar-check" tone="neutral" />
    </div>

    @if ($service['count'])
        <div class="section-title">@lang('Service bills')</div>

        <div class="stat-grid">
            <x-stat-card label="Bills" :value="$service['count']" icon="bi-tools" tone="neutral" />
            <x-stat-card label="Billed" :value="$service['billed']" :money="true" icon="bi-receipt" tone="brand" />
            <x-stat-card label="Settled" :value="$service['settled']" :money="true" icon="bi-check2-circle" tone="success" />
            <x-stat-card label="Service Due" :value="$service['due']" :money="true" icon="bi-exclamation-circle"
                         tone="danger" hint="not included in current due" />
        </div>
    @endif

    {{-- ------------------------------------------------------------- trend --}}
    <div class="section-title">@lang('Month by month')</div>

    <div class="panel-grid panel-grid--wide viz mb-3">
        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('Sales and collections')</h6>
                <span class="panel__sub">@lang('last 12 months')</span>
            </div>
            <div class="viz-legend">
                <span class="viz-legend__item">
                    <span class="viz-legend__swatch" style="background: var(--viz-1)"></span>@lang('Net sales')
                </span>
                <span class="viz-legend__item">
                    <span class="viz-legend__swatch" style="background: var(--viz-2)"></span>@lang('Cash received')
                </span>
            </div>
            <div class="panel__body">
                <div id="customerTrendChart" style="min-height: 280px"></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head">
                <h6 class="panel__title">@lang('How old the due is')</h6>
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
                                <span class="ageing-carry__label">@lang('Not on an open invoice')</span>
                                <span class="ageing-carry__note">@lang('brought forward, or credit the customer holds')</span>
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
                <h6 class="panel__title">@lang('Recent orders')</h6>
                <span class="panel__sub">@lang('latest 10')</span>
            </div>
            <div class="panel__body">
                @if (!count($stats['recentOrders']))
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
                                @foreach ($stats['recentOrders'] as $order)
                                    @php $number = $order->invoice_no ?: $order->oid ?: '#' . $order->id; @endphp
                                    <tr>
                                        <td>
                                            @if ($canOrder)
                                                <a class="mini-table__name" href="{{ route('admin.order.show', $order->id) }}">{{ $number }}</a>
                                            @else
                                                <span class="mini-table__name">{{ $number }}</span>
                                            @endif
                                            <span class="mini-table__sub">{{ $day($order->date) }}</span>
                                        </td>
                                        <td class="mini-table__num">{{ $money($order->totalamount) }}</td>
                                        <td class="mini-table__num">
                                            {{ $money($order->order_due) }}
                                            @if ($canPay && $order->order_due > 0.009)
                                                <span class="mini-table__sub">
                                                    <a href="{{ route('admin.orderpayment.create', ['order_id' => $order->id]) }}">@lang('Receive')</a>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="mini-table__age">{{ __($order->payment_status) }}</td>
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
                @if ($ledgerUrl)
                    <a class="panel__link" href="{{ $ledgerUrl }}">@lang('Full ledger')</a>
                @endif
            </div>
            <div class="panel__body">
                @if (!count($stats['recentReceipts']))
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
                                @foreach ($stats['recentReceipts'] as $line)
                                    <tr>
                                        <td>
                                            <span class="mini-table__name">{{ __($line['type']) }}{{ $line['ref'] ? ' · ' . $line['ref'] : '' }}</span>
                                            <span class="mini-table__sub">{{ $day($line['date']) }} · {{ $line['details'] }}</span>
                                        </td>
                                        <td class="mini-table__num">{{ $money($line['cash']) }}</td>
                                        <td class="mini-table__num">{{ $money($line['credit']) }}</td>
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
            <span class="panel__sub">@lang('all time, by net sales to this customer')</span>
        </div>
        <div class="panel__body">
            @if (!count($stats['products']))
                <div class="panel__empty">@lang('This customer has not bought anything yet.')</div>
            @else
                <div class="table-responsive">
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th scope="col">@lang('SL')</th>
                                <th scope="col">@lang('Product')</th>
                                <th scope="col" class="mini-table__num">@lang('Orders')</th>
                                <th scope="col" class="mini-table__num">@lang('Qty')</th>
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
                                    <td class="mini-table__num">{{ $row['orders'] }}</td>
                                    <td class="mini-table__num">{{ $qty($row['qty']) }}</td>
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
    <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="customerEdit">
        @include('admin.partials.party_form', ['party' => 'customer', 'user' => $user])
    </div>

    <div id="userStatusModal" class="modal fade" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        @if ($user->status == Status::USER_ACTIVE)
                            <span>@lang('Ban User')</span>
                        @else
                            <span>@lang('Unban User')</span>
                        @endif
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.customers.status', $user->id) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        @if ($user->status == Status::USER_ACTIVE)
                            <div class="form-group">
                                <label class="form-label" for="reason">@lang('Reason')</label>
                                <textarea id="reason" class="form-control" name="reason" rows="4" required></textarea>
                            </div>
                        @else
                            <p><span>@lang('Ban reason was'):</span></p>
                            <p>{{ $user->ban_reason }}</p>
                            <h4 class="text-center mt-3">@lang('Are you sure to unban this user?')</h4>
                        @endif
                    </div>
                    <div class="modal-footer">
                        @if ($user->status == Status::USER_ACTIVE)
                            <button type="submit" class="btn btn-primary w-100">@lang('Submit')</button>
                        @else
                            <button type="button" class="btn btn-dark"
                                data-bs-dismiss="modal">@lang('No')</button>
                            <button type="submit" class="btn btn-primary">@lang('Yes')</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-confirmation-modal />
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.customers.all') }}" />
    @if ($ledgerUrl)
        <a href="{{ $ledgerUrl }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-journal-text"></i> @lang('Ledger')
        </a>
    @endif
    @if (adminCan('admin.customers.statement'))
        <a href="{{ route('admin.customers.statement', $user->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-text"></i> @lang('Statement')
        </a>
    @endif
    @if (adminCan('admin.customers.update'))
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#customerEdit"
                aria-controls="customerEdit" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}">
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
        var edit = document.getElementById('customerEdit');
        edit.addEventListener('shown.bs.collapse', function () {
            edit.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        var el = document.querySelector('#customerTrendChart');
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
                { name: @json(__('Net sales')),     data: @json(collect($stats['trend'])->pluck('sales')) },
                { name: @json(__('Cash received')), data: @json(collect($stats['trend'])->pluck('collected')) }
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
