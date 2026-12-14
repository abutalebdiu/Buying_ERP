@extends('admin.layouts.app', ['title' => 'Operating Cost'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Operating Cost', 'url' => 'admin.reports.operatingcost'])

    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $byDepartment = $report['departments'];
    @endphp

    <div class="row g-3 mb-3">
        @foreach ([
            ['This Period', $report['total'], 'primary', 'bi-cash-stack'],
            ['Same Period Last Year', $report['previous'], 'secondary', 'bi-clock-history'],
            ['Change', $report['change'], 'info', 'bi-graph-up'],
            ['Cost Lines', count($report['rows']), 'secondary', 'bi-list-ol'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">
                            @if ($label === 'Change')
                                {{ $value === null ? '—' : number_format($value, 1) . '%' }}
                            @elseif ($label === 'Cost Lines')
                                {{ $value }}
                            @else
                                {{ $money($value) }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">
                <i class="bi bi-cash-stack"></i> @lang('Operating Cost By Category') —
                {{ date('d M Y', strtotime($report['from'])) }} @lang('to') {{ date('d M Y', strtotime($report['to'])) }}
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.operatingcost.table')
            </div>
            <small class="text-muted">
                @lang('These are the chart\'s own operating expense accounts, which the expense categories were mapped to, so this total is the same Operating Expenses figure the Income Statement shows. An account nobody spent anything on, this year or last, is left out.')
            </small>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-diagram-2"></i> @lang('By Department')</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle oc">
                    <thead>
                        <tr class="head">
                            <th>@lang('Department')</th>
                            <th class="num" style="width:170px">@lang('Expenses')</th>
                            <th class="num" style="width:170px">@lang('Payroll')</th>
                            <th class="num" style="width:170px">@lang('Total')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byDepartment['rows'] as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td class="num">{{ $money($row['expense']) }}</td>
                                <td class="num">{{ $money($row['payroll']) }}</td>
                                <td class="num"><strong>{{ $money($row['total']) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">@lang('Nothing to attribute to a department yet')</td></tr>
                        @endforelse
                        @if ($byDepartment['unattributed'] > 0)
                            <tr class="text-muted">
                                <td>
                                    @lang('Not attributed')
                                    <small class="d-block">@lang('no employee behind the cost, so no department to put it in')</small>
                                </td>
                                <td colspan="2"></td>
                                <td class="num">{{ $money($byDepartment['unattributed']) }}</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="total">
                            <th colspan="3" class="text-end">@lang('Total')</th>
                            <th class="num">{{ $money($byDepartment['total']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <small class="text-muted">
                @lang('Worked out from the documents rather than the journal, because a journal line knows its account but not whose department spent it. The department comes from the employee on the expense or the payroll run, so anything with no employee behind it is shown separately rather than dropped.')
            </small>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .oc .num { text-align: right; white-space: nowrap; }
        .oc code { font-size: .8rem; }
        .oc tfoot th { background: rgba(127, 127, 127, .12); }
    </style>
@endpush
