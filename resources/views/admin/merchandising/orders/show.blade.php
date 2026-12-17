@extends('admin.layouts.app', ['title' => 'Order Merchandising'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $status = \App\Support\OrderMerch::status($order);
        $confirmed = \App\Support\OrderMerch::isConfirmed($order);
        $open = ! in_array($status, ['Closed', 'Cancelled'], true);
        $agency = ($order->business_model ?: 'agency') === 'agency';
        $cur = $names['currency'] ?: '';
        $num = fn ($v, $d = 2) => number_format((float) $v, $d);
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
        $rate = fn ($v) => rtrim(rtrim(number_format((float) $v, 4), '0'), '.');
        $tone = ['Draft' => 'secondary', 'Confirmed' => 'primary', 'In production' => 'info', 'Shipped' => 'success', 'Closed' => 'dark', 'Cancelled' => 'danger'][$status] ?? 'secondary';
        $here = '/admin/order/' . $order->id . '/merchandising';
        $bases = \App\Support\Commission::BASES;
        $today = now()->toDateString();
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">

        {{-- ------------------------------------------------ header --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-bag-check"></i></span>
                    <div>
                        <h5 class="erp-title">{{ $order->oid ?: __('Order') . ' #' . $order->id }}
                            <span class="badge bg-{{ $tone }} ms-1">{{ __($status) }}</span>
                            @if ($order->revision)
                                <span class="badge bg-light text-dark border ms-1">@lang('Revision') {{ $order->revision }}</span>
                            @endif
                        </h5>
                        <div class="erp-sub">{{ collect([$order->customer?->code, $order->customer?->company_name])->filter()->implode(' - ') }}
                            · {{ __(\App\Support\OrderMerch::MODELS[$order->business_model ?: 'agency'] ?? '') }}
                            @if ($order->po_number) · @lang('PO') {{ $order->po_number }} @endif</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    {{-- The old local-sale view, only where it holds something: payments or returns entered before the export flow. --}}
                    @if (\App\Support\OldSales::open() || $order->orderpayments()->exists() || $order->orderreturn()->exists())
                        <a href="{{ route('admin.order.show', $order->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-receipt"></i> @lang('Order & Bill')</a>
                    @endif
                    @if (adminCan('admin.ordermerch.create'))
                        <a href="{{ route('admin.ordermerch.create', ['copy_from' => $order->id]) }}" class="btn btn-outline-secondary btn-sm" title="@lang('A new order starting from this one')"><i class="bi bi-copy"></i> @lang('Copy Order')</a>
                    @endif
                    @if ($open && $status !== 'Shipped' && adminCan('admin.ordermerch.editorder'))
                        <a href="{{ route('admin.ordermerch.editorder', $order->id) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-list-ul"></i> @lang('Edit Order')</a>
                    @endif
                    @if ($open && adminCan('admin.ordermerch.edit'))
                        <a href="{{ route('admin.ordermerch.edit', $order->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit Terms')</a>
                    @endif
                    @if ($status === 'Draft' && adminCan('admin.ordermerch.confirm'))
                        <form method="POST" action="{{ route('admin.ordermerch.confirm', $order->id) }}" class="d-inline"
                              onsubmit="return confirm('{{ __('Confirm this order? Its commission will be fixed, and later changes will be kept as revisions.') }}')">
                            @csrf
                            <button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> @lang('Confirm Order')</button>
                        </form>
                    @endif
                    @if ($status !== 'Draft' && ! empty(\App\Support\OrderMerch::STATUSES[$status]) && adminCan('admin.ordermerch.status'))
                        <div class="dropdown">
                            <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="bi bi-flag"></i> @lang('Move To')</button>
                            <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 280px">
                                <form method="POST" action="{{ route('admin.ordermerch.status', $order->id) }}">
                                    @csrf
                                    <label class="form-label" for="to">@lang('New status')</label>
                                    <select name="to" id="to" class="form-select form-select-sm mb-2" required>
                                        @foreach (\App\Support\OrderMerch::STATUSES[$status] as $next)
                                            <option value="{{ $next }}">{{ __($next) }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label" for="status_reason">@lang('Reason') <small class="text-muted">(@lang('needed to cancel'))</small></label>
                                    <input type="text" name="reason" id="status_reason" class="form-control form-control-sm mb-2" maxlength="191">
                                    <button class="btn btn-primary btn-sm w-100">@lang('Save')</button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> {{ $errors->first() }}</div>
                @endif
                <dl class="row erp-detail mb-0">
                    <div class="col-6 col-md-3"><dt>@lang('Money Path')</dt><dd>{{ __(\App\Support\OrderMerch::MONEY_PATHS[$order->money_path ?: 'pass_through'] ?? '-') }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Currency')</dt><dd>{{ $cur ?: '-' }} @if ($cur) <small class="text-muted">@ {{ $rate($order->exchange_rate) }}</small> @endif</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Season') / @lang('Brand')</dt><dd>{{ collect([$names['season'], $names['brand']])->filter()->implode(' · ') ?: '-' }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Merchandiser')</dt><dd>{{ $names['employees'][$order->merchandiser_id ?? ''] ?? '-' }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Incoterm') / @lang('Payment')</dt><dd>{{ collect([$names['incoterm'], $names['payment_term']])->filter()->implode(' · ') ?: '-' }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Ports')</dt><dd>{{ $names['ports'][$order->loading_port_id ?? ''] ?? '-' }} <i class="bi bi-arrow-right"></i> {{ $names['ports'][$order->destination_port_id ?? ''] ?? '-' }}</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Ship Mode') / @lang('Tolerance')</dt><dd>{{ __(\App\Support\OrderMerch::SHIP_MODES[$order->ship_mode ?? ''] ?? '-') }} · ±{{ $rate($order->tolerance_pct) }}%</dd></div>
                    <div class="col-6 col-md-3"><dt>@lang('Commission')</dt><dd>
                        @if (! $agency) @lang('None (direct export)')
                        @elseif ($order->commission_basis) {{ __($bases[$order->commission_basis ?? ''] ?? '') }} {{ $rate($order->commission_rate) }}
                            @if ($names['agreement']) <small class="text-muted">· {{ $names['agreement'] }}</small> @endif
                        @else <span class="text-muted">@lang('From the agreement at confirmation')</span>
                        @endif
                    </dd></div>
                </dl>
            </div>
            @if ($confirmed)
                <div class="card-footer small text-muted"><i class="bi bi-lock"></i> @lang('Confirmed') {{ \Illuminate\Support\Carbon::parse($order->confirmed_at)->format('d M Y h:i A') }} @lang('by') {{ $names['confirmed_by'] ?? '-' }}. {{ $agency ? __('Commission is fixed; every change since is kept as a revision.') : __('Every change since is kept as a revision.') }}</div>
            @endif
        </div>

        {{-- ------------------------------------------------ headline figures --}}
        <div class="row g-3 mt-0 mb-3">
            @foreach ([
                ['Order Qty', $qty($figures['qty']), __('pcs'), 'bi-box-seam', 'primary'],
                ['FOB Value', $num($figures['value']), $cur, 'bi-currency-exchange', 'primary'],
                ['In BDT', $num($figures['base']), __('at') . ' ' . $rate($order->exchange_rate ?: 1), 'bi-bank', 'secondary'],
                $agency
                    ? ['Commission', $num($figures['commission']), $cur . ' · ' . number_format($figures['commission_pct'], 2) . '%', 'bi-percent', $figures['commission_pct'] > $figures['warn_pct'] ? 'danger' : 'success']
                    : ['Margin', $num($figures['value'] - $figures['factory']), $cur . ' · ' . __('buyer less factory price'), 'bi-graph-up', ($figures['value'] - $figures['factory']) < 0 ? 'danger' : 'success'],
            ] as [$label, $value, $sub, $icon, $color])
                <div class="col-6 col-lg-3">
                    <div class="card h-100 mb-0 border-start border-3 border-{{ $color }}">
                        <div class="card-body py-3">
                            <div class="text-muted small text-uppercase"><i class="bi {{ $icon }}"></i> {{ __($label) }}</div>
                            <div class="fs-4 fw-semibold">{{ $value }}</div>
                            <div class="small text-muted">{{ $sub }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($agency && $figures['commission_pct'] > $figures['warn_pct'])
            <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i>
                @lang('Commission is :pct% of the FOB value, above the :limit% that Bangladesh Bank allows as foreign agent commission without approval.', ['pct' => number_format($figures['commission_pct'], 2), 'limit' => $rate($figures['warn_pct'])])</div>
        @endif

        {{-- ------------------------------------------------ lines --}}
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-list-check"></i></span>
                <h6 class="erp-title mb-0">@lang('Order Lines')</h6>
                <span class="badge bg-light text-dark border">{{ $lines->count() }}</span>
                <small class="text-muted ms-auto">@lang('Products, quantities and prices are changed on the order screen.')</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th>@lang('SL')</th><th>@lang('Style') / @lang('Product')</th><th>@lang('Colour')</th><th class="text-end">@lang('Qty')</th>
                            <th class="text-end">@lang('Buyer Price')</th><th>@lang('Factory')</th><th class="text-end">@lang('Factory Price')</th>
                            @if ($agency)<th>@lang('Commission')</th><th class="text-end">@lang('Amount')</th>@else<th class="text-end">@lang('Margin')</th>@endif<th>@lang('Ship Date')</th><th class="text-end">@lang('Action')</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($lines as $line)
                            @php $sized = $breakdowns->where('order_detail_id', $line->id)->sum('qty'); @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><div class="fw-semibold">{{ $names['styles'][$line->style_id ?? ''] ?? '-' }}</div><small class="text-muted">{{ $line->product?->name }}</small></td>
                                <td>{{ $names['colors'][$line->color_id ?? ''] ?? '-' }}</td>
                                <td class="text-end">{{ $qty($line->qty) }} <small class="text-muted">{{ $names['uoms'][$line->uom_id ?? ''] ?? '' }}</small>
                                    @if ($sized > 0) <div class="small {{ $sized < (float) $line->qty ? 'text-warning' : 'text-success' }}">@lang('sized') {{ $qty($sized) }}</div> @endif</td>
                                <td class="text-end">{{ $rate($line->price) }}</td>
                                <td>{{ $names['factories'][$line->factory_id ?? ''] ?? '-' }}</td>
                                <td class="text-end">{{ $rate($line->factory_price) }}</td>
                                @if ($agency)
                                    <td>@if ($line->commission_basis) {{ __($bases[$line->commission_basis ?? ''] ?? '') }} {{ $rate($line->commission_rate) }} @else <span class="text-muted">@lang('Order / agreement')</span> @endif</td>
                                    <td class="text-end">{{ $num($line->commission_amount) }}</td>
                                @else
                                    <td class="text-end">{{ $num(((float) $line->price - (float) $line->factory_price) * (float) $line->qty) }}</td>
                                @endif
                                <td>{{ $line->ship_on ? \Illuminate\Support\Carbon::parse($line->ship_on)->format('d M Y') : '-' }}</td>
                                <td class="text-end">
                                    @if ($open && adminCan('admin.ordermerch.editline'))
                                        <a href="{{ route('admin.ordermerch.editline', $line->id) }}" class="btn btn-sm btn-outline-primary" title="@lang('Edit line')"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if ($open && adminCan('admin.ordermerch.sizegrid'))
                                        <a href="{{ route('admin.ordermerch.sizegrid', $line->id) }}" class="btn btn-sm btn-outline-secondary" title="@lang('Colour & size grid')"><i class="bi bi-grid-3x3-gap"></i> @lang('Grid')</a>
                                    @elseif ($open && adminCan('admin.ordersizebreakdown.create'))
                                        <a href="{{ route('admin.ordersizebreakdown.create', ['order_detail_id' => $line->id, 'order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-sm btn-outline-secondary" title="@lang('Add size breakdown')"><i class="bi bi-grid-3x3-gap"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $agency ? 11 : 10 }}" class="text-center text-muted py-4">@lang('This order has no lines yet. Add products on the order screen.')</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-3">
            {{-- ------------------------------------------------ deliveries --}}
            <div class="col-12 col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex align-items-center gap-2">
                        <span class="erp-icon erp-icon-sm"><i class="bi bi-truck"></i></span>
                        <h6 class="erp-title mb-0">@lang('Deliveries')</h6>
                        <small class="text-muted">{{ $qty($figures['delivered']) }} / {{ $qty($figures['qty']) }} @lang('planned')</small>
                        @if ($open && adminCan('admin.ordermerch.deliveries'))
                            <a href="{{ route('admin.ordermerch.deliveries', $order->id) }}" class="btn btn-outline-primary btn-sm ms-auto"><i class="bi bi-list-ol"></i> @lang('Add Several')</a>
                        @endif
                        @if ($open && adminCan('admin.orderdelivery.create'))
                            <a href="{{ route('admin.orderdelivery.create', ['order_id' => $order->id, 'delivery_no' => ($deliveries->max('delivery_no') ?? 0) + 1, 'ship_mode' => $order->ship_mode, 'destination_port_id' => $order->destination_port_id, 'return_to' => $here]) }}" class="btn btn-primary btn-sm {{ adminCan('admin.ordermerch.deliveries') ? '' : 'ms-auto' }}"><i class="bi bi-plus-lg"></i> @lang('Add')</a>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light"><tr><th>@lang('No')</th><th>@lang('Line')</th><th>@lang('Ex-Factory')</th><th>@lang('ETD')</th><th class="text-end">@lang('Qty')</th><th>@lang('Mode')</th><th class="text-end"></th></tr></thead>
                                <tbody>
                                @forelse ($deliveries as $d)
                                    @php $dl = $lines->firstWhere('id', $d->order_detail_id); @endphp
                                    <tr>
                                        <td>{{ $d->delivery_no }}</td>
                                        <td>{{ $dl ? ($names['styles'][$dl->style_id ?? ''] ?? $dl->product?->name) : __('Whole order') }}</td>
                                        <td>{{ $d->ex_factory_on ? \Illuminate\Support\Carbon::parse($d->ex_factory_on)->format('d M Y') : '-' }}</td>
                                        <td>{{ $d->etd ? \Illuminate\Support\Carbon::parse($d->etd)->format('d M Y') : '-' }}</td>
                                        <td class="text-end">{{ $qty($d->qty) }}</td>
                                        <td>{{ __(\App\Support\OrderMerch::SHIP_MODES[$d->ship_mode ?? ''] ?? '-') }}</td>
                                        <td class="text-end text-nowrap">
                                            @if ($open && adminCan('admin.orderdelivery.edit'))
                                                <a href="{{ route('admin.orderdelivery.edit', ['orderdelivery' => $d->id, 'return_to' => $here]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">@lang('No deliveries planned yet.')</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ------------------------------------------------ size breakdown --}}
            <div class="col-12 col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex align-items-center gap-2">
                        <span class="erp-icon erp-icon-sm"><i class="bi bi-grid-3x3-gap"></i></span>
                        <h6 class="erp-title mb-0">@lang('Colour & Size Breakdown')</h6>
                        <small class="text-muted ms-auto">@lang('Add from a line above')</small>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light"><tr><th>@lang('Line')</th><th>@lang('Colour')</th><th>@lang('Size')</th><th class="text-end">@lang('Qty')</th><th class="text-end">@lang('Price')</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($breakdowns as $b)
                                    @php $bl = $lines->firstWhere('id', $b->order_detail_id); @endphp
                                    <tr>
                                        <td>{{ $bl ? ($names['styles'][$bl->style_id ?? ''] ?? $bl->product?->name) : '-' }}</td>
                                        <td>{{ $names['colors'][$b->color_id ?? ''] ?? '-' }}</td>
                                        <td>{{ $names['sizes'][$b->size_id ?? ''] ?? '-' }}</td>
                                        <td class="text-end">{{ $qty($b->qty) }}</td>
                                        <td class="text-end">{{ $rate($b->price) }}</td>
                                        <td class="text-end">
                                            @if ($open && adminCan('admin.ordersizebreakdown.edit'))
                                                <a href="{{ route('admin.ordersizebreakdown.edit', ['ordersizebreakdown' => $b->id, 'return_to' => $here]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">@lang('No colour and size breakdown yet.')</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ------------------------------------------------ T&A --}}
            <div class="col-12">
                <div class="card mb-0">
                    <div class="card-header d-flex flex-wrap align-items-center gap-2">
                        <span class="erp-icon erp-icon-sm"><i class="bi bi-calendar2-check"></i></span>
                        <h6 class="erp-title mb-0">@lang('T&A Plan')</h6>
                        @php $late = $tasks->filter(fn ($t) => ! $t->actual_on && $t->planned_on < $today)->count(); @endphp
                        @if ($late) <span class="badge bg-danger">{{ $late }} @lang('late')</span> @endif
                        <div class="ms-auto d-flex flex-wrap gap-2">
                            @if ($open && $tasks->isEmpty() && $templates->isNotEmpty() && adminCan('admin.ordermerch.taplan'))
                                <form method="POST" action="{{ route('admin.ordermerch.taplan', $order->id) }}" class="d-flex gap-2">
                                    @csrf
                                    <select name="ta_template_id" class="form-select form-select-sm" required aria-label="@lang('T&A Template')">
                                        <option value="">@lang('Plan from a template')</option>
                                        @foreach ($templates as $tpl)
                                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-outline-primary btn-sm text-nowrap"><i class="bi bi-magic"></i> @lang('Make Plan')</button>
                                </form>
                            @endif
                            @if ($open && adminCan('admin.tatask.create'))
                                <a href="{{ route('admin.tatask.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> @lang('Add Task')</a>
                            @endif
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light"><tr><th>@lang('Task')</th><th>@lang('Planned')</th><th>@lang('Done')</th><th>@lang('Responsible')</th><th>@lang('Delay Reason')</th><th>@lang('State')</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($tasks as $t)
                                    @php
                                        $state = $t->actual_on ? ($t->actual_on > $t->planned_on ? ['Done late', 'warning'] : ['Done', 'success'])
                                            : ($t->planned_on < $today ? ['Late', 'danger'] : ['Open', 'secondary']);
                                    @endphp
                                    <tr>
                                        <td>{{ $t->name }}</td>
                                        <td>{{ \Illuminate\Support\Carbon::parse($t->planned_on)->format('d M Y') }}</td>
                                        <td>{{ $t->actual_on ? \Illuminate\Support\Carbon::parse($t->actual_on)->format('d M Y') : '-' }}</td>
                                        <td>{{ $names['employees'][$t->responsible_id ?? ''] ?? '-' }}</td>
                                        <td>{{ $names['delays'][$t->delay_reason_id ?? ''] ?? '-' }}</td>
                                        <td><span class="badge bg-{{ $state[1] }} {{ $state[1] === 'warning' ? 'text-dark' : '' }}">{{ __($state[0]) }}</span></td>
                                        <td class="text-end">
                                            @if ($open && adminCan('admin.tatask.edit'))
                                                <a href="{{ route('admin.tatask.edit', ['tatask' => $t->id, 'return_to' => $here]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">@lang('No T&A plan yet. Make one from a template, or add tasks one by one.')</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ------------------------------------------------ sourcing & production (design 7.6) --}}
            @include('admin.sourcing.partials.order-sourcing', ['order' => $order, 'here' => $here])

            {{-- ------------------------------------------------ QC & lab tests (design 7.7) --}}
            @include('admin.quality.partials.order-qc', ['order' => $order, 'here' => $here])

            {{-- ------------------------------------------------ stock held for the order (design 7.8) --}}
            @include('admin.inventory.partials.order-stock', ['order' => $order, 'here' => $here])

            {{-- ------------------------------------------------ shipments & export papers (design 7.9) --}}
            @include('admin.commercial.partials.order-shipments', ['order' => $order])
            @include('admin.realization.partials.order-money', ['order' => $order])
            @include('admin.finance.partials.order-profit', ['order' => $order])

            {{-- ------------------------------------------------ commission shares --}}
            @if ($agency)
                <div class="col-12">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex align-items-center gap-2">
                            <span class="erp-icon erp-icon-sm"><i class="bi bi-people"></i></span>
                            <h6 class="erp-title mb-0">@lang('Commission Shares')</h6>
                            <small class="text-muted">{{ $num($figures['shared']) }} / {{ $num($figures['commission']) }} {{ $cur }}</small>
                            @if ($open && $confirmed && adminCan('admin.commissionshare.create'))
                                <a href="{{ route('admin.commissionshare.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-primary btn-sm ms-auto"><i class="bi bi-plus-lg"></i> @lang('Add')</a>
                            @endif
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light"><tr><th>@lang('Paid To')</th><th>@lang('Basis')</th><th class="text-end">@lang('Rate')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('In BDT')</th><th></th></tr></thead>
                                    <tbody>
                                    @forelse ($shares as $s)
                                        <tr>
                                            <td>{{ $s->party_label }} <small class="text-muted">({{ $s->party_type === 'employee' ? __('Employee') : __('Agent') }})</small></td>
                                            <td>{{ __(\App\Support\OrderMerch::SHARE_BASES[$s->basis ?? ''] ?? $s->basis) }}</td>
                                            <td class="text-end">{{ $rate($s->rate) }}</td>
                                            <td class="text-end">{{ $num($s->amount) }}</td>
                                            <td class="text-end">{{ $num($s->base_amount) }}</td>
                                            <td class="text-end">
                                                @if ($open && adminCan('admin.commissionshare.edit'))
                                                    <a href="{{ route('admin.commissionshare.edit', ['commissionshare' => $s->id, 'return_to' => $here]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-4">{{ $confirmed ? __('No shares. The whole commission stays with the buying house.') : __('Shares can be added once the order is confirmed.') }}</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ------------------------------------------------ revisions --}}
            <div class="col-12">
                <div class="card h-100 mb-0">
                    <div class="card-header d-flex align-items-center gap-2">
                        <span class="erp-icon erp-icon-sm"><i class="bi bi-clock-history"></i></span>
                        <h6 class="erp-title mb-0">@lang('Revisions')</h6>
                        <span class="badge bg-light text-dark border">{{ $revisions->count() }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light"><tr><th>@lang('No')</th><th>@lang('Reason')</th><th>@lang('By')</th><th>@lang('Approval')</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($revisions as $r)
                                    <tr>
                                        <td>{{ $r->revision }}</td>
                                        <td>{{ $r->reason }}<div class="small text-muted">{{ optional($r->created_at)->format('d M Y h:i A') }}</div></td>
                                        <td>{{ $r->entryuser?->name ?? '-' }}</td>
                                        <td>@if ($r->approved_by) <span class="badge bg-success">@lang('Approved')</span> <small class="text-muted">{{ $r->approver?->name }}</small>
                                            @else <span class="badge bg-warning text-dark">@lang('Waiting')</span> @endif</td>
                                        <td class="text-end"><a href="{{ route('admin.ordermerch.revision', $r->id) }}" class="btn btn-sm btn-outline-secondary" title="@lang('What changed')"><i class="bi bi-eye"></i></a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">{{ $confirmed ? __('No changes since confirmation.') : __('Changes are kept as revisions once the order is confirmed.') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('admin.partials.attachments', ['type' => 'ordermerch', 'record' => $order])
@endsection
