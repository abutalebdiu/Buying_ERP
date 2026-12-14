@extends('admin.layouts.app', ['title' => 'Employee Detail - ' . $employee->name])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@php
    $sym   = gs('cur_sym');
    $day   = fn ($v) => $v ? date('d M Y', strtotime($v)) : null;
    $pay   = $stats['pay'];
    $claim = $stats['claims'];
    $work  = $stats['work'];
    $fund  = $stats['fund'];
    // each route is asked once, however many rows link to it
    $may   = [];
    $can   = function (string $route) use (&$may) { return $may[$route] ??= adminCan($route); };
@endphp

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- ------------------------------------------------------ the employee --}}
    <div class="panel mb-3">
        <div class="panel__head">
            <h5 class="panel__title">{{ $employee->name }}</h5>
            <span class="panel__sub">{{ $employee->designation }}</span>
            <span class="badge bg-{{ $employee->status === 'Active' ? 'success' : 'secondary' }}">{{ __($employee->status) }}</span>
        </div>
        <div class="panel__body">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                @foreach ([
                    'EMP ID'            => $employee->emp_id,
                    'Department'        => $employee->department?->name,
                    'Branch'            => $employee->branch_id ? \Illuminate\Support\Facades\DB::table('branches')->where('id', $employee->branch_id)->value('name') : null,
                    'Budget Department' => ($cc = $employee->cost_center_id ? \Illuminate\Support\Facades\DB::table('cost_centers')->where('id', $employee->cost_center_id)->first(['code', 'name']) : null) ? trim($cc->code . ' ' . $cc->name) : null,
                    'Mobile'            => $employee->mobile,
                    'Email'             => $employee->email,
                    'Joined At'         => $day($employee->joindate),
                    'Date of birth'     => $day($employee->dob),
                    'NID'               => $employee->nid,
                    'Education'         => $employee->education,
                    'Father'            => $employee->father,
                    'Mother'            => $employee->mother,
                    'Emergency Name'    => $employee->emergency_contact_name,
                    'Emergency'         => $employee->emergency_contact,
                    'Address'           => trim($employee->address . ($employee->city ? ', ' . $employee->city : ''), ', '),
                    'Provident Fund'    => $employee->pf_allow === 'Yes' ? __('Member') : __('Not a member'),
                    'Portal Sign In'    => $employee->canLogin() ? __('Enabled') : __('Not set'),
                ] as $label => $value)
                    <div class="col">
                        <small class="text-muted d-block">@lang($label)</small>
                        <span class="fw-semibold text-break">{{ $value ?: '—' }}</span>
                    </div>
                @endforeach
                <div class="col">
                    <small class="text-muted d-block">@lang('CV Attachment')</small>
                    @if ($employee->attachment)
                        <a href="{{ route('admin.employee.attachment', $employee) }}" target="_blank" rel="noopener">@lang('CV Download')</a>
                    @else
                        <span class="fw-semibold">—</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($stats['pending'])
        <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center">
            <i class="bi bi-hourglass-split"></i>
            <strong>@lang('Waiting for a decision'):</strong>
            @foreach ($stats['pending'] as $label => $count)
                <span class="badge bg-warning text-dark">{{ __($label) }} {{ $count }}</span>
            @endforeach
            @if ($can('admin.employeerequest.index'))
                <a class="ms-auto" href="{{ route('admin.employeerequest.index') }}">@lang('Employee Requests')</a>
            @endif
        </div>
    @endif

    <div class="stat-grid">
        <x-stat-card label="Monthly Salary" :value="$stats['salary']" :money="true" icon="bi-cash-stack" tone="brand" />
        <x-stat-card label="Salary Not Yet Paid" :value="$pay['unpaid']" :money="true" icon="bi-hourglass-split"
                     :tone="$pay['unpaid'] > 0 ? 'danger' : 'success'" hint="generated, less payments" />
        <x-stat-card label="Loan Due" :value="$stats['loanDue']" :money="true" icon="bi-bank"
                     :tone="$stats['loanDue'] > 0 ? 'warning' : 'success'" />
        <x-stat-card label="Provident Fund Balance" :value="$fund['total']" :money="true" icon="bi-piggy-bank" tone="info"
                     :hint="'own ' . number_format($fund['employee'], 2) . ', company ' . number_format($fund['employer'], 2)"
                     :url="$can('admin.providentfund.statement') ? route('admin.providentfund.statement', $employee->id) : null" />
    </div>

    {{-- --------------------------------------------------------------- pay --}}
    <div class="section-title">@lang('Salary statistics')</div>

    <div class="stat-grid">
        <x-stat-card label="Salary Sheets" :value="$pay['sheets']" icon="bi-file-earmark-spreadsheet" tone="neutral" />
        <x-stat-card label="Salary Generated" :value="$pay['earned']" :money="true" icon="bi-calculator" tone="brand" />
        <x-stat-card label="Salary Paid" :value="$pay['paid']" :money="true" icon="bi-check2-circle" tone="success" />
        <x-stat-card label="Overtime" :value="$pay['overtime']" :money="true" icon="bi-clock" tone="info" />
        <x-stat-card label="Festival Bonus" :value="$pay['bonus']" :money="true" icon="bi-gift" tone="info" />
        <x-stat-card label="Deductions" :value="$pay['deductions']" :money="true" icon="bi-dash-circle" tone="warning" />
        <x-stat-card label="Total Paid to Employee" :value="$pay['cash']" :money="true" icon="bi-cash-coin" tone="brand"
                     hint="every payment from the accounts" />
        <x-stat-card label="Received from Employee" :value="$pay['received']" :money="true" icon="bi-arrow-down-circle"
                     tone="neutral" />
    </div>

    {{-- ------------------------------------------------- advances and claims --}}
    <div class="section-title">@lang('Advance, loan and claims')</div>

    <div class="stat-grid">
        <x-stat-card label="Salary Advance" :value="$claim['advance']" :money="true" icon="bi-wallet2" tone="warning" />
        <x-stat-card label="Loan Taken" :value="$claim['loan']" :money="true" icon="bi-bank" tone="warning" hint="with interest" />
        <x-stat-card label="Loan Repaid" :value="$claim['repaid']" :money="true" icon="bi-arrow-return-left" tone="success" />
        <x-stat-card label="Conveyance" :value="$claim['conveyance']" :money="true" icon="bi-signpost-2" tone="neutral" />
        <x-stat-card label="Expense Claims" :value="$claim['expense']" :money="true" icon="bi-receipt" tone="neutral" />
    </div>

    {{-- -------------------------------------------------------------- work --}}
    <div class="section-title">@lang('Attendance and work')</div>

    <div class="stat-grid">
        <x-stat-card label="Attendance This Month" :value="$work['month']" icon="bi-calendar-check" tone="brand" hint="day(s)" />
        <x-stat-card label="Attendance All Time" :value="$work['present']" icon="bi-calendar3" tone="neutral" hint="day(s)" />
        <x-stat-card label="Approved Leave" :value="$work['leave']" icon="bi-calendar-x" tone="warning" hint="day(s)" />
        <x-stat-card label="Orders Referred" :value="$work['orders']" icon="bi-bag-check" tone="info" />
        <x-stat-card label="Referred Sales" :value="$work['sales']" :money="true" icon="bi-graph-up-arrow" tone="success" />
        <x-stat-card label="Commission" :value="$work['commission']" :money="true" icon="bi-percent" tone="success" />
        <x-stat-card label="Quotations" :value="$work['quotations']" icon="bi-file-earmark-text" tone="neutral" />
        <x-stat-card label="Requisitions" :value="$work['requisitions']" icon="bi-box-seam" tone="neutral" />
        <x-stat-card label="Service Bills" :value="$work['bills']" icon="bi-tools" tone="neutral"
                     :hint="$work['bills'] ? 'billed ' . number_format($work['billed'], 2) : null" />
    </div>

    {{-- ------------------------------------------------------------- trend --}}
    <div class="section-title">@lang('Month by month')</div>

    <div class="panel viz mb-3">
        <div class="panel__head">
            <h6 class="panel__title">@lang('Money paid and received')</h6>
            <span class="panel__sub">@lang('last 12 months')</span>
        </div>
        <div class="viz-legend">
            <span class="viz-legend__item">
                <span class="viz-legend__swatch" style="background: var(--viz-1)"></span>@lang('Paid to employee')
            </span>
            <span class="viz-legend__item">
                <span class="viz-legend__swatch" style="background: var(--viz-2)"></span>@lang('Received from employee')
            </span>
        </div>
        <div class="panel__body">
            <div id="employeeTrendChart" style="min-height: 280px"></div>
        </div>
    </div>

    {{-- ----------------------------------------------------------- history --}}
    <div class="section-title">@lang('Full history')</div>

    <div class="card">
        <ul class="nav nav-tabs flex-wrap" role="tablist">
            @foreach ($stats['tabs'] as $key => $tab)
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-{{ $key }}"
                            data-bs-toggle="pill" data-bs-target="#pane-{{ $key }}" role="tab"
                            aria-controls="pane-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        {{ __($tab['label']) }}
                        <span class="badge bg-secondary">{{ collect($tab['groups'])->sum(fn ($g) => $g['rows']->count()) }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="card-body">
            <div class="tab-content">
                @foreach ($stats['tabs'] as $key => $tab)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="pane-{{ $key }}" role="tabpanel"
                         aria-labelledby="tab-{{ $key }}">
                        @foreach ($tab['groups'] as $group)
                            <h6 class="{{ $loop->first ? '' : 'mt-4' }}">{{ __($group['title']) }}</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th>@lang('SL')</th>
                                            @foreach ($group['columns'] as [$heading, $value, $type])
                                                <th class="{{ $type === 'money' ? 'text-end' : '' }}">{{ __($heading) }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($group['rows'] as $row)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                @foreach ($group['columns'] as [$heading, $value, $type])
                                                    @php $cell = $value($row); @endphp
                                                    @if ($type === 'money')
                                                        <td class="text-end">{{ number_format((float) $cell, 2) }}</td>
                                                    @elseif ($type === 'link')
                                                        <td>
                                                            @if ($can($cell[1]))
                                                                <a href="{{ route($cell[1], $cell[2]) }}">{{ $cell[0] }}</a>
                                                            @else
                                                                {{ $cell[0] }}
                                                            @endif
                                                        </td>
                                                    @else
                                                        <td>{{ $cell === null || $cell === '' ? '—' : $cell }}</td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr>
                                                <td class="text-center text-muted" colspan="{{ count($group['columns']) + 1 }}">{{ __($emptyMessage) }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <p class="text-muted small mb-0 mt-2">
                @lang('Every record is listed. Pending, refused, cancelled and deleted rows are not counted in the figures above.')
            </p>
        </div>
    </div>

    @include('admin.hr.partials.employee-hr', ['employee' => $employee])

    <x-confirmation-modal />
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.employee.index') }}" />
    @if ($employee->status === 'Active' && adminCan('admin.employee.portal'))
        <form action="{{ route('admin.employee.portal', $employee->id) }}" method="POST" class="d-inline">
            @csrf
            <button class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-right"></i> @lang('Employee Dashboard')</button>
        </form>
    @endif
    @if (adminCan('admin.employee.edit'))
        <a href="{{ route('admin.employee.edit', $employee->id) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> @lang('Edit')
        </a>
    @endif
    @if (adminCan('admin.employee.create'))
        <a href="{{ route('admin.employee.create') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-plus-lg"></i> @lang('Add New Employee')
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

        var el = document.querySelector('#employeeTrendChart');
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
                { name: @json(__('Paid to employee')),       data: @json(collect($stats['trend'])->pluck('paid')) },
                { name: @json(__('Received from employee')), data: @json(collect($stats['trend'])->pluck('received')) }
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
