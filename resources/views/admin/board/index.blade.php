@extends('admin.layouts.app', ['title' => 'Management Dashboard'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Board;
        $m = fn ($v) => Board::money($v);
        $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
        $curs = \Illuminate\Support\Facades\DB::table('currencies')->pluck('code', 'id');
        $monthLabel = \Carbon\Carbon::createFromFormat('Y-m-d', $month . '-01')->format('F Y');
        $branchName = $branchId ? ($branches[$branchId] ?? '') : null;
        $filters = in_array($tab, ['owner', 'management', 'merchandising'], true);
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}" id="board">
        {{-- ------------------------------------------------ header, tabs and filters --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-speedometer2"></i></span>
                    <div>
                        <h5 class="erp-title">{{ $tab === 'owner' ? __('Business Overview') : __('Management Dashboard') }}</h5>
                        <div class="erp-sub">
                            @if (in_array($tab, ['owner', 'management'], true)) @lang('Figures for :m', ['m' => $monthLabel])@if ($branchName) · {{ $branchName }}@endif. @lang('Money in taka (BDT); foreign money at its own rate.')
                            @elseif ($tab === 'merchandising') @lang('Open work today')@if ($branchName) · {{ $branchName }}@endif.
                            @elseif ($tab === 'commercial') @lang('LCs, BTB bills, EXP forms and documents at the bank that need attention.')
                            @else @lang('Cash, money to receive and pay, and the budget, as of today.')
                            @endif
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @include('admin.board.partials.views', ['code' => 'board.index'])
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.dashboard', ['classic' => 1]) }}"><i class="bi bi-grid"></i> @lang('Old Dashboard')</a>
                </div>
            </div>
            <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <ul class="nav nav-pills small" role="tablist">
                    @foreach ($tabs as $t)
                        @php [$label, $icon] = Board::TABS[$t]; @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === $t ? 'active' : '' }}" href="{{ route('admin.board.index', array_filter(['tab' => $t, 'month' => in_array($t, ['owner', 'management'], true) ? request('month') : null, 'branch_id' => in_array($t, ['owner', 'management', 'merchandising'], true) ? $branchId : null])) }}"><i class="{{ $icon }}"></i> {{ __($label) }}</a>
                        </li>
                    @endforeach
                </ul>
                @if ($filters)
                    <form method="GET" action="{{ route('admin.board.index') }}" class="d-flex flex-wrap gap-2 align-items-center" id="board-filters">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        @if (in_array($tab, ['owner', 'management'], true))
                            <label class="small text-muted" for="month">@lang('Month')</label>
                            <input type="month" class="form-control form-control-sm @error('month') is-invalid @enderror" style="width:auto" id="month" name="month" value="{{ $month }}" max="{{ now()->addYear()->format('Y-m') }}" min="2020-01">
                        @endif
                        <select class="form-select form-select-sm @error('branch_id') is-invalid @enderror" style="width:auto" name="branch_id" aria-label="@lang('Branch')">
                            <option value="">@lang('All branches')</option>
                            @foreach ($branches as $id => $name)<option value="{{ $id }}" @selected($branchId === (int) $id)>{{ $name }}</option>@endforeach
                        </select>
                        <button class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> @lang('Show')</button>
                    </form>
                @endif
            </div>
            @if ($errors->any())
                <div class="card-body pt-0"><div class="alert alert-danger small mb-0 py-2">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
            @endif
        </div>

        @if ($tab === 'owner')
            @include('admin.board.partials.owner')

        @elseif ($tab === 'management')
            @php
                $c = $data['cards'];
                $cards = [
                    ['Orders Confirmed', 'BDT '.$m($c['orders']['bdt']), __(':n order(s) in :m', ['n' => $c['orders']['n'], 'm' => $monthLabel]), 'bi-bag-check', 'primary'],
                    ['Goods Shipped', 'BDT '.$m($c['shipped']['bdt']), __(':n shipment(s), FOB value', ['n' => $c['shipped']['n']]), 'bi-truck', 'success'],
                    ['Money to Receive', 'BDT '.$m($c['receivable']['bdt']), $c['receivable']['overdue_n'] ? __('BDT :a overdue on :n invoice(s)', ['a' => $m($c['receivable']['overdue_bdt']), 'n' => $c['receivable']['overdue_n']]) : __('Nothing overdue'), 'bi-cash-coin', $c['receivable']['overdue_n'] ? 'danger' : 'info'],
                    ['Cash and Bank Now', 'BDT '.$m($c['cash']['bdt']), __(':n account(s), foreign money at today\'s rate', ['n' => $c['cash']['n']]), 'bi-bank', 'warning'],
                ];
            @endphp
            @include('admin.commercial.partials.cards')

            <div class="row g-3 mt-0">
                <div class="col-xl-8">
                    {{-- KPI targets --}}
                    <div class="card" id="board-kpis">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <span class="erp-icon"><i class="bi bi-bullseye"></i></span>
                                <div>
                                    <h5 class="erp-title">@lang('Targets Against Actual')</h5>
                                    <div class="erp-sub">@lang('The target for this month is used; if none, the quarter\'s, then the year\'s.')</div>
                                </div>
                            </div>
                            @if (adminCan('admin.kpitarget.create'))
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.kpitarget.create', ['period' => $month]) }}"><i class="bi bi-plus-lg"></i> @lang('Add Target')</a>
                            @endif
                        </div>
                        <div class="card-body">
                            @if (empty($data['kpis']))
                                <div class="text-muted small">@lang('No targets set for this month, its quarter or its year.')
                                    @if (adminCan('admin.kpitarget.create'))<a href="{{ route('admin.kpitarget.create', ['period' => $month]) }}">@lang('Set a target')</a>@endif
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle small mb-0">
                                        <thead class="table-light"><tr><th class="text-start">@lang('Measure')</th><th class="text-start">@lang('Period')</th><th class="text-end">@lang('Target')</th><th class="text-end">@lang('Actual')</th><th style="width:30%">@lang('Reached')</th></tr></thead>
                                        <tbody>
                                        @foreach ($data['kpis'] as $k)
                                            @php $pct = $k->pct; $color = $pct === null ? 'secondary' : ($pct >= 100 ? 'success' : ($pct >= 70 ? 'warning' : 'danger')); @endphp
                                            <tr>
                                                <td class="text-start">{{ __($k->label) }}</td>
                                                <td class="text-start">{{ $k->period }} @if ($k->partial)<span class="badge bg-light text-dark border">@lang('so far')</span>@endif</td>
                                                <td class="text-end">{{ Board::show($k->kind, $k->target) }}</td>
                                                <td class="text-end fw-semibold">{{ Board::show($k->kind, $k->actual) }}</td>
                                                <td>
                                                    @if ($pct === null)<span class="text-muted">@lang('No data yet')</span>
                                                    @else
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="{{ min(100, $pct) }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-{{ $color }}" style="width: {{ min(100, $pct) }}%"></div></div>
                                                            <span class="text-{{ $color }} fw-semibold">{{ number_format($pct, 1) }}%</span>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- 12-month trend --}}
                    <div class="card mt-3" id="board-trend">
                        <div class="card-header">
                            <div class="d-flex align-items-center gap-3">
                                <span class="erp-icon"><i class="bi bi-graph-up"></i></span>
                                <div>
                                    <h5 class="erp-title">@lang('Last 12 Months')</h5>
                                    <div class="erp-sub">@lang('Orders confirmed and goods shipped each month, in BDT.')</div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body"><div id="trendChart" style="min-height:280px"></div></div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card" id="board-flow">
                        <div class="card-header">
                            <div class="d-flex align-items-center gap-3">
                                <span class="erp-icon"><i class="bi bi-arrow-left-right"></i></span>
                                <div><h5 class="erp-title">@lang('This Month at a Glance')</h5><div class="erp-sub">{{ $monthLabel }}</div></div>
                            </div>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush small">
                                <li class="list-group-item d-flex justify-content-between px-0"><span>@lang('Orders open (confirmed or in production)')</span><strong>{{ $c['open']['n'] }} · BDT {{ $m($c['open']['bdt']) }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between px-0"><span>@lang('Shipments due in 14 days')</span><strong>{{ $c['due']['n'] }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between px-0"><span>@lang('Shipments past their ETD')</span><strong class="{{ $c['due']['late'] ? 'text-danger' : '' }}">{{ $c['due']['late'] }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between px-0"><span>@lang('Commission received')</span><strong>BDT {{ $m($c['received']['commission']) }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between px-0"><span>@lang('Export money received')</span><strong>BDT {{ $m($c['received']['export']) }}</strong></li>
                            </ul>
                        </div>
                    </div>

                    <div class="card mt-3" id="board-buyers">
                        <div class="card-header">
                            <div class="d-flex align-items-center gap-3">
                                <span class="erp-icon"><i class="bi bi-people"></i></span>
                                <div><h5 class="erp-title">@lang('Top Buyers This Year')</h5><div class="erp-sub">@lang('By orders confirmed, :y to date', ['y' => substr($month, 0, 4)])</div></div>
                            </div>
                        </div>
                        <div class="card-body">
                            @if ($data['buyers']->isEmpty())
                                <div class="text-muted small">@lang('No orders confirmed this year yet.')</div>
                            @else
                                <table class="table table-sm small mb-0">
                                    <tbody>
                                    @foreach ($data['buyers'] as $i => $b)
                                        <tr><td class="text-muted" style="width:28px">{{ $i + 1 }}</td><td class="text-start">{{ $b->buyer }} <span class="text-muted">{{ $b->code }}</span>
                                            <div class="d-flex justify-content-between text-muted"><span>{{ trans_choice(':n order|:n orders', $b->n, ['n' => $b->n]) }}</span><span class="fw-semibold text-body">BDT {{ $m($b->bdt) }}</span></div></td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>

                    @include('admin.board.partials.home')
                </div>
            </div>

            @push('script-lib')
                <script src="{{ assetv('assets/admin/js/apexcharts.min.js') }}"></script>
            @endpush
            @push('script')
                <script>
                    (function () {
                        const t = @json($data['trend']);
                        const el = document.getElementById('trendChart');
                        if (!el || typeof ApexCharts === 'undefined') return;
                        new ApexCharts(el, {
                            chart: {type: 'bar', height: 280, toolbar: {show: false}, fontFamily: 'inherit'},
                            series: [{name: @json(__('Orders confirmed')), data: t.orders.map(v => v ?? 0)}, {name: @json(__('Goods shipped')), data: t.shipped}],
                            xaxis: {categories: t.labels},
                            yaxis: {labels: {formatter: v => (v >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : (v >= 1e3 ? (v / 1e3).toFixed(0) + 'K' : v))}},
                            dataLabels: {enabled: false},
                            colors: ['#4f46e5', '#16a34a'],
                            plotOptions: {bar: {columnWidth: '55%', borderRadius: 3}},
                            tooltip: {y: {formatter: v => 'BDT ' + Number(v).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}},
                            legend: {position: 'top'}
                        }).render();
                    })();
                </script>
            @endpush

        @elseif ($tab === 'merchandising')
            @php
                $qc = $data['qc'];
                $passPct = $qc['all'] ? round($qc['pass'] / $qc['all'] * 100, 1) : null;
                $cards = [
                    ['Late T&A Tasks', $data['ta_n'], __('Planned date passed, not done'), 'bi-calendar-x', $data['ta_n'] ? 'danger' : 'success'],
                    ['Samples Due', $data['samples_n'], __('Not sent, needed within 14 days'), 'bi-box-seam', $data['samples_n'] ? 'warning' : 'success'],
                    ['Open CAPAs', $data['capa_n'], __(':n past due date', ['n' => $data['capa_late']]), 'bi-tools', $data['capa_late'] ? 'danger' : 'info'],
                    ['Final Inspections Passed', $passPct === null ? '—' : $passPct . '%', __(':p of :a in the last 30 days', ['p' => $qc['pass'], 'a' => $qc['all']]), 'bi-patch-check', 'primary'],
                ];
            @endphp
            @include('admin.commercial.partials.cards')
            <div class="row g-3 mt-0">
                <div class="col-xl-8">
                    <div class="card" id="board-ta">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-calendar-x"></i></span>
                            <div><h5 class="erp-title">@lang('Late T&A Tasks')</h5><div class="erp-sub">@lang('Oldest first; the first 10 of :n.', ['n' => $data['ta_n']])</div></div></div></div>
                        <div class="card-body">
                            @if ($data['ta']->isEmpty())<div class="text-muted small">@lang('No late tasks.')</div>
                            @else
                                <table class="table table-sm small align-middle mb-0"><thead class="table-light"><tr><th class="text-start">@lang('Task')</th><th class="text-start">@lang('Order')</th><th class="text-end">@lang('Planned')</th><th class="text-end">@lang('Days Late')</th></tr></thead><tbody>
                                @foreach ($data['ta'] as $t)
                                    <tr><td class="text-start">{{ $t->name }}</td>
                                        <td class="text-start">@if (adminCan('admin.ordermerch.show'))<a href="{{ route('admin.ordermerch.show', $t->order_id) }}">{{ $t->oid }}</a>@else{{ $t->oid }}@endif <span class="text-muted">{{ $t->po_number }}</span></td>
                                        <td class="text-end">{{ $date($t->planned_on) }}</td><td class="text-end text-danger fw-semibold">{{ (int) \Carbon\Carbon::parse($t->planned_on)->diffInDays(now()->startOfDay()) }}</td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                    <div class="card mt-3" id="board-capa">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-tools"></i></span>
                            <div><h5 class="erp-title">@lang('Open CAPAs')</h5><div class="erp-sub">@lang('Corrective actions after failed inspections, by due date.')</div></div></div></div>
                        <div class="card-body">
                            @if ($data['capas']->isEmpty())<div class="text-muted small">@lang('No open CAPAs.')</div>
                            @else
                                <table class="table table-sm small align-middle mb-0"><thead class="table-light"><tr><th class="text-start">@lang('Action')</th><th class="text-start">@lang('Inspection')</th><th class="text-start">@lang('Order')</th><th class="text-end">@lang('Due')</th></tr></thead><tbody>
                                @foreach ($data['capas'] as $cp)
                                    <tr><td class="text-start" style="white-space:normal">@if (adminCan('admin.capa.show'))<a href="{{ route('admin.capa.show', $cp->id) }}">{{ \Illuminate\Support\Str::limit($cp->action, 70) }}</a>@else{{ \Illuminate\Support\Str::limit($cp->action, 70) }}@endif</td>
                                        <td class="text-start">{{ $cp->inspection }}</td><td class="text-start">{{ $cp->oid ?: '—' }}</td>
                                        <td class="text-end {{ $cp->due_on && $cp->due_on < now()->toDateString() ? 'text-danger fw-semibold' : '' }}">{{ $date($cp->due_on) }}</td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card" id="board-status">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bag"></i></span>
                            <div><h5 class="erp-title">@lang('Orders by Status')</h5><div class="erp-sub">@lang(':n factory PO(s) issued, BDT :a', ['n' => $data['po_n'], 'a' => $m($data['po_bdt'])])</div></div></div></div>
                        <div class="card-body">
                            @if ($data['status']->isEmpty())<div class="text-muted small">@lang('No orders yet.')</div>
                            @else
                                <ul class="list-group list-group-flush small">
                                    @foreach ($data['status'] as $st => $n)
                                        <li class="list-group-item d-flex justify-content-between px-0"><span>{{ __($st) }}</span>
                                            @if (adminCan('admin.ordermerch.index'))<a class="fw-semibold" href="{{ route('admin.ordermerch.index', ['status' => $st]) }}">{{ $n }}</a>@else<strong>{{ $n }}</strong>@endif</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                    <div class="card mt-3" id="board-samples">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-box-seam"></i></span>
                            <div><h5 class="erp-title">@lang('Samples Due')</h5><div class="erp-sub">@lang('Needed within 14 days, not sent yet.')</div></div></div></div>
                        <div class="card-body">
                            @if ($data['samples']->isEmpty())<div class="text-muted small">@lang('No samples due.')</div>
                            @else
                                <table class="table table-sm small mb-0"><tbody>
                                @foreach ($data['samples'] as $sm)
                                    <tr><td class="text-start">@if (adminCan('admin.sample.show'))<a href="{{ route('admin.sample.show', $sm->id) }}">{{ $sm->code }}</a>@else{{ $sm->code }}@endif <span class="text-muted">{{ $sm->style }}</span></td>
                                        <td class="text-end {{ $sm->required_on < now()->toDateString() ? 'text-danger fw-semibold' : '' }}">{{ $date($sm->required_on) }}</td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        @elseif ($tab === 'commercial')
            @php
                $cards = [
                    ['EXP Forms Late', $data['exp_submit_late'] + $data['exp_money_late'], __(':a to submit, :b money overdue', ['a' => $data['exp_submit_late'], 'b' => $data['exp_money_late']]), 'bi-file-earmark-text', ($data['exp_submit_late'] + $data['exp_money_late']) ? 'danger' : 'success'],
                    ['LCs Near Their Dates', $data['lcs']->count(), __('Last shipment or expiry soon'), 'bi-bank', $data['lcs']->count() ? 'warning' : 'success'],
                    ['BTB Bills Due in 30 Days', 'BDT '.$m($data['bills_bdt']), __(':n bill(s) to pay', ['n' => $data['bills']->count()]), 'bi-bank2', 'info'],
                    ['Documents at the Bank', $data['bank_n'], __('BDT :a not accepted yet', ['a' => $m($data['bank_bdt'])]), 'bi-folder2-open', 'primary'],
                ];
            @endphp
            @include('admin.commercial.partials.cards')
            <div class="row g-3 mt-0">
                <div class="col-xl-6">
                    <div class="card" id="board-exp">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span>
                            <div><h5 class="erp-title">@lang('EXP Forms to Act On')</h5><div class="erp-sub">@lang('Late or due soon, for the bank or for export money.')</div></div></div></div>
                        <div class="card-body">
                            @if ($data['exps']->isEmpty())<div class="text-muted small">@lang('No EXP form needs action.')</div>
                            @else
                                <table class="table table-sm small align-middle mb-0"><thead class="table-light"><tr><th class="text-start">@lang('EXP No.')</th><th class="text-start">@lang('Shipment')</th><th class="text-end">@lang('Value')</th><th class="text-start">@lang('State')</th></tr></thead><tbody>
                                @foreach ($data['exps']->take(10) as $e)
                                    <tr><td class="text-start">@if (adminCan('admin.expform.show'))<a href="{{ route('admin.expform.show', $e->id) }}">{{ $e->exp_no }}</a>@else{{ $e->exp_no }}@endif</td>
                                        <td class="text-start">{{ $e->shipment ?: '—' }}</td><td class="text-end">{{ $curs[$e->currency_id ?? ''] ?? '' }} {{ $m($e->value) }}</td>
                                        <td class="text-start"><span class="badge bg-{{ $e->color }}">{{ $e->state_label }}</span></td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                    <div class="card mt-3" id="board-bank">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-folder2-open"></i></span>
                            <div><h5 class="erp-title">@lang('Documents at the Bank')</h5><div class="erp-sub">@lang('Submitted, not accepted yet. Oldest first.')</div></div></div></div>
                        <div class="card-body">
                            @if ($data['bank']->isEmpty())<div class="text-muted small">@lang('No documents waiting at the bank.')</div>
                            @else
                                <table class="table table-sm small mb-0"><tbody>
                                @foreach ($data['bank'] as $d)
                                    <tr><td class="text-start">@if (adminCan('admin.lcdocumentsubmission.show'))<a href="{{ route('admin.lcdocumentsubmission.show', $d->id) }}">{{ $d->code }}</a>@else{{ $d->code }}@endif <span class="text-muted">{{ $d->lc_no }}</span></td>
                                        <td class="text-end">{{ $date($d->submitted_on) }}</td><td class="text-end">{{ $m($d->amount) }}</td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-xl-6">
                    <div class="card" id="board-lcs">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bank"></i></span>
                            <div><h5 class="erp-title">@lang('LCs Near Their Dates')</h5><div class="erp-sub">@lang('Last shipment date or expiry within :n days.', ['n' => \App\Support\Lc::warnDays()])</div></div></div></div>
                        <div class="card-body">
                            @if ($data['lcs']->isEmpty())<div class="text-muted small">@lang('No LC is near its dates.')</div>
                            @else
                                <div class="table-responsive"><table class="table table-sm small align-middle mb-0"><thead class="table-light"><tr><th class="text-start">@lang('LC No. and Buyer')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('Last Shipment')</th><th class="text-end">@lang('Expiry')</th></tr></thead><tbody>
                                @foreach ($data['lcs']->take(10) as $l)
                                    <tr><td class="text-start">@if (adminCan('admin.lc.show'))<a href="{{ route('admin.lc.show', $l->id) }}">{{ $l->lc_no }}</a>@else{{ $l->lc_no }}@endif<div class="text-muted">{{ $l->buyer ?: '—' }}</div></td>
                                        <td class="text-end text-nowrap">{{ $curs[$l->currency_id ?? ''] ?? '' }} {{ $m($l->cur_amount) }}</td>
                                        <td class="text-end text-nowrap">{{ $date($l->cur_last_ship) }}</td><td class="text-end text-nowrap">{{ $date($l->cur_expires) }}</td></tr>
                                @endforeach
                                </tbody></table></div>
                            @endif
                        </div>
                    </div>
                    <div class="card mt-3" id="board-btb">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bank2"></i></span>
                            <div><h5 class="erp-title">@lang('BTB Bills Due in 30 Days')</h5><div class="erp-sub">@lang('Accepted bills not paid yet, by maturity date.')</div></div></div></div>
                        <div class="card-body">
                            @if ($data['bills']->isEmpty())<div class="text-muted small">@lang('No BTB bill falls due in 30 days.')</div>
                            @else
                                <table class="table table-sm small mb-0"><tbody>
                                @foreach ($data['bills'] as $b)
                                    <tr><td class="text-start">@if (adminCan('admin.btblc.show'))<a href="{{ route('admin.btblc.show', $b->btb_id) }}">{{ $b->btb_no }}</a>@else{{ $b->btb_no }}@endif <span class="text-muted">{{ $b->bill_no }}</span></td>
                                        <td class="text-end {{ $b->maturity_on < now()->toDateString() ? 'text-danger fw-semibold' : '' }}">{{ $date($b->maturity_on) }}</td><td class="text-end text-nowrap">{{ $b->currency }} {{ $m($b->amount) }}</td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        @else
            @php
                $a = $data;
                $cards = [
                    ['Cash and Bank Now', 'BDT '.$m($a['cash_bdt']), __(':n account(s)', ['n' => $a['positions']->count()]), 'bi-bank', 'primary'],
                    ['Money to Receive', 'BDT '.$m($a['receivable_bdt']), __('BDT :a overdue; export money still to come BDT :b', ['a' => $m($a['receivable_overdue_bdt']), 'b' => $m($a['to_come_bdt'])]), 'bi-cash-coin', $a['receivable_overdue_bdt'] > 0 ? 'danger' : 'success'],
                    ['Money to Pay Factories', 'BDT '.$m($a['payable_bdt']), __('BDT :a overdue', ['a' => $m($a['payable_overdue_bdt'])]), 'bi-buildings', $a['payable_overdue_bdt'] > 0 ? 'danger' : 'info'],
                    ['BTB Bills to Pay', 'BDT '.$m($a['btb_bdt']), __('Accepted, not paid yet'), 'bi-bank2', 'warning'],
                ];
            @endphp
            @include('admin.commercial.partials.cards')
            <div class="row g-3 mt-0">
                <div class="col-xl-7">
                    <div class="card" id="board-cash">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bank"></i></span>
                                <div><h5 class="erp-title">@lang('Cash and Bank Accounts')</h5><div class="erp-sub">@lang('Foreign money at today\'s rate.')</div></div></div>
                            @if (adminCan('admin.treasury.desk'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.treasury.desk') }}">@lang('Treasury Desk')</a>@endif
                        </div>
                        <div class="card-body">
                            @if ($a['positions']->isEmpty())<div class="text-muted small">@lang('No cash or bank accounts yet.')</div>
                            @else
                                <table class="table table-sm small align-middle mb-0"><thead class="table-light"><tr><th class="text-start">@lang('Account')</th><th class="text-end">@lang('Balance')</th><th class="text-end">@lang('In BDT')</th></tr></thead><tbody>
                                @foreach ($a['positions'] as $p)
                                    <tr><td class="text-start">{{ $p->title }} <span class="text-muted">{{ $p->bank }}</span></td><td class="text-end">{{ $p->currency }} {{ $m($p->balance) }}</td><td class="text-end fw-semibold {{ $p->value < 0 ? 'text-danger' : '' }}">{{ $m($p->value) }}</td></tr>
                                @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-xl-5">
                    <div class="card" id="board-budget">
                        <div class="card-header"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pie-chart"></i></span>
                            <div><h5 class="erp-title">@lang('Spending Against Budget')</h5><div class="erp-sub">@lang('Approved budget for this financial year, to the end of this month.')</div></div></div></div>
                        <div class="card-body">
                            @if (! $a['budget'])
                                <div class="text-muted small">@lang('No approved budget for this financial year.')</div>
                            @else
                                @php $b = $a['budget']; $color = $b->pct === null ? 'secondary' : ($b->pct > 100 ? 'danger' : ($b->pct > 90 ? 'warning' : 'success')); @endphp
                                <div class="small text-muted mb-1">{{ $b->scope }} · {{ $b->label }}</div>
                                <div class="d-flex justify-content-between small"><span>@lang('Spent') BDT {{ $m($b->actual) }}</span><span>@lang('Budget') BDT {{ $m($b->budget) }}</span></div>
                                <div class="progress my-2" style="height:10px"><div class="progress-bar bg-{{ $color }}" style="width: {{ min(100, (float) $b->pct) }}%"></div></div>
                                <div class="small"><strong class="text-{{ $color }}">{{ $b->pct === null ? '—' : number_format($b->pct, 1) . '%' }}</strong> @lang('used') · @lang(':n line(s) over budget', ['n' => $b->over])</div>
                                @if (adminCan('admin.budgetdesk.report'))<a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('admin.budgetdesk.report', ['budget_id' => $b->id]) }}">@lang('Budget vs Actual')</a>@endif
                            @endif
                        </div>
                    </div>
                    <div class="card mt-3">
                        <div class="card-body d-flex flex-wrap gap-2">
                            @if (adminCan('admin.finance.desk'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.finance.desk') }}">@lang('Finance Desk')</a>@endif
                            @if (adminCan('admin.income.desk'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.income.desk') }}">@lang('Commission Desk')</a>@endif
                            @if (adminCan('admin.commissioninvoice.index'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.commissioninvoice.index') }}">@lang('Commission Invoices')</a>@endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
