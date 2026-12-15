@extends('admin.layouts.app', ['title' => 'Budget vs Actual'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @include('report.inc.print_frame', ['title' => 'Budget vs Actual', 'period' => isset($year) && $year ? $year->name : null])
    @php
        use App\Support\Export;
        $m = fn ($v) => Export::money($v);
        $expB = collect($budgets)->sum(fn ($x) => $x->report['totals']['Expense']['budget']);
        $expA = collect($budgets)->sum(fn ($x) => $x->report['totals']['Expense']['actual']);
        $overCount = collect($budgets)->sum(fn ($x) => $x->over->count());
        $label = $months[$upto - 1][1] ?? '';
        $cards = [
            ['Approved Budgets', count($budgets), $drafts ? __(':n draft(s) waiting for approval', ['n' => $drafts]) : __('No drafts waiting'), 'bi-pie-chart', count($budgets) ? 'info' : 'secondary'],
            ['Expense Budget to Date', 'BDT '.$m($expB), __('All approved budgets, to the end of :m', ['m' => $label]), 'bi-wallet2', 'info'],
            ['Expense Actual to Date', 'BDT '.$m($expA), $expB > 0.005 ? __(':p% of budget used', ['p' => round($expA / $expB * 100, 1)]) : __('No expense budget'), 'bi-receipt', $expA > $expB + 0.005 ? 'danger' : 'success'],
            ['Lines Over Budget', $overCount, $overCount ? __('Ledgers spending more than budgeted to date') : __('Every ledger within budget'), 'bi-exclamation-octagon', $overCount ? 'danger' : 'success'],
        ];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-bar-chart-line"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Budget against Actual') @if ($year)<span class="badge bg-light text-dark border ms-1">{{ $year->name }}</span>@endif</h5>
                        <div class="erp-sub">@lang('Each approved budget: the whole company, a branch, or a department (cost center). Expense used over 100% is over budget. Actual also counts spending on ledgers a budget does not list.')</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                @include('admin.board.partials.views', ['code' => 'budgetdesk.report'])
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> @lang('Print')</button>
                <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                    <select name="year" class="form-select form-select-sm" style="width:auto" aria-label="@lang('Financial Year')" onchange="this.form.upto.value=''; this.form.submit()">
                        @foreach ($years as $y)<option value="{{ $y->id }}" @selected($year && $y->id === $year->id)>{{ $y->name }}</option>@endforeach
                    </select>
                    <select name="upto" class="form-select form-select-sm" style="width:auto" aria-label="@lang('Up to')" onchange="this.form.submit()">
                        @foreach ($months as $i => $mm)<option value="{{ $i + 1 }}" @selected($upto === $i + 1)>@lang('Up to :m', ['m' => $mm[1]])</option>@endforeach
                    </select>
                    @if (adminCan('admin.budget.create'))
                        <a href="{{ route('admin.budget.create', ['financial_year_id' => $year->id ?? null]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> @lang('New Budget')</a>
                    @endif
                </form>
                </div>
            </div>
            <div class="card-body">
                @if (! $budgets)
                    <div class="text-muted small">@lang('No approved budget for this year yet. Make one, fill its months and have another user approve it.')</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light">
                            <tr>
                                <th class="text-start">@lang('Scope')</th>
                                <th class="text-start">@lang('Budget')</th>
                                <th class="text-end">@lang('Expense Budget')</th>
                                <th class="text-end">@lang('Expense Actual')</th>
                                <th style="min-width:9rem">@lang('Used')</th>
                                <th class="text-end">@lang('Income Budget')</th>
                                <th class="text-end">@lang('Income Actual')</th>
                                <th class="text-center">@lang('Over')</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($budgets as $x)
                                @php
                                    $t = $x->report['totals'];
                                    $pct = $t['Expense']['budget'] > 0.005 ? round($t['Expense']['actual'] / $t['Expense']['budget'] * 100, 1) : null;
                                    $tone = $pct === null ? 'secondary' : ($pct > 100 ? 'danger' : ($pct > 90 ? 'warning' : 'success'));
                                    $kind = $x->budget->cost_center_id ? __('Department') : ($x->budget->branch_id ? __('Branch') : __('Company'));
                                @endphp
                                <tr>
                                    <td class="text-start" style="white-space:normal"><span class="fw-semibold">{{ $x->scope }}</span><div class="text-muted">{{ $kind }}</div></td>
                                    <td class="text-start">
                                        @if (adminCan('admin.budget.show'))<a href="{{ route('admin.budget.show', [$x->budget->id, 'upto' => $upto]) }}">{{ $x->budget->name }}</a>@else{{ $x->budget->name }}@endif
                                        <span class="text-muted">v{{ $x->budget->version }}</span>
                                    </td>
                                    <td class="text-end">{{ $m($t['Expense']['budget']) }}</td>
                                    <td class="text-end">{{ $m($t['Expense']['actual']) }}</td>
                                    <td>
                                        @if ($pct === null)<span class="text-muted">-</span>@else
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height:.45rem"><div class="progress-bar bg-{{ $tone }}" style="width: {{ min(100, $pct) }}%"></div></div>
                                                <span class="text-nowrap">{{ $pct }}%</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $m($t['Income']['budget']) }}</td>
                                    <td class="text-end">{{ $m($t['Income']['actual']) }}</td>
                                    <td class="text-center">@if ($x->over->count())<span class="badge bg-danger">{{ $x->over->count() }}</span>@else<span class="text-success"><i class="bi bi-check2"></i></span>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        @php $over = collect($budgets)->flatMap(fn ($x) => $x->over->map(fn ($r) => (object) ['scope' => $x->scope, 'budget' => $x->budget, 'row' => $r])); @endphp
        @if ($over->isNotEmpty())
            <div class="card mt-3">
                <div class="card-header">
                    <div class="d-flex align-items-center gap-3">
                        <span class="erp-icon"><i class="bi bi-exclamation-octagon"></i></span>
                        <div>
                            <h5 class="erp-title">@lang('Over Budget')</h5>
                            <div class="erp-sub">@lang('Expense ledgers that have spent more than budgeted to the end of :m.', ['m' => $label])</div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-0">
                            <thead class="table-light"><tr><th class="text-start">@lang('Scope')</th><th class="text-start">@lang('Ledger')</th><th class="text-end">@lang('Budget to Date')</th><th class="text-end">@lang('Actual to Date')</th><th class="text-end">@lang('Over by')</th></tr></thead>
                            <tbody>
                            @foreach ($over->sortBy('row.variance') as $o)
                                <tr>
                                    <td class="text-start">{{ $o->scope }}</td>
                                    <td class="text-start"><span class="fw-semibold">{{ $o->row->code }}</span> {{ $o->row->name }}</td>
                                    <td class="text-end">{{ $m($o->row->budget) }}</td>
                                    <td class="text-end">{{ $m($o->row->actual) }}</td>
                                    <td class="text-end text-danger fw-semibold">{{ $m(-$o->row->variance) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
