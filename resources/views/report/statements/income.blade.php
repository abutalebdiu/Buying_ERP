@extends('admin.layouts.app', ['title' => 'Income Statement'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Income Statement', 'url' => 'admin.reports.incomestatement'])

    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @unless ($agrees)
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            <strong>@lang('This statement and the Profit &amp; Loss report disagree.')</strong>
            @lang('The journal says') {{ $money($report['net_profit']) }},
            @lang('the Profit &amp; Loss report says') {{ $money($legacy['net']) }} —
            @lang('a difference of') <strong>{{ $money(abs($report['net_profit'] - $legacy['net'])) }}</strong>.
            @lang('The two are worked out in completely different ways, so one of them has a bug. Report this.')
        </div>
    @endunless

    <div class="row g-3 mb-3">
        @foreach ([
            ['Revenue', $report['revenue'], 'primary', 'bi-cash-coin'],
            ['Gross Profit', $report['gross_profit'], $report['gross_profit'] < 0 ? 'danger' : 'info', 'bi-graph-up'],
            ['Operating Profit', $report['operating_profit'], $report['operating_profit'] < 0 ? 'danger' : 'info', 'bi-gear'],
            [$report['net_profit'] < 0 ? 'Net Loss' : 'Net Profit', abs($report['net_profit']),
                $report['net_profit'] < 0 ? 'danger' : 'success', 'bi-trophy'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">{{ $money($value) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">
                <i class="bi bi-file-earmark-bar-graph"></i> @lang('Income Statement') —
                {{ date('d M Y', strtotime($report['from'])) }} @lang('to') {{ date('d M Y', strtotime($report['to'])) }}
            </h6>
        </div>
        <div class="card-body">
            <div class="row justify-content-center">
                <div class="col-xl-10">
                    <div class="table-responsive">
                        @include('report.statements.income_table', ['linked' => true])
                    </div>

                    <div class="alert alert-{{ $agrees ? 'light border' : 'danger' }} mt-3 mb-0">
                        <i class="bi bi-{{ $agrees ? 'check-circle' : 'exclamation-octagon' }}"></i>
                        @lang('Checked against the Profit &amp; Loss report, which is worked out from the source tables rather than the journal:')
                        <strong>{{ $money($legacy['net']) }}</strong>
                        @if (abs($manual) > 0.004)
                            + @lang('hand-written journal entries') <strong>{{ $money($manual) }}</strong>
                            = <strong>{{ $money($legacy['net'] + $manual) }}</strong>
                        @endif
                        @if ($agrees)
                            — @lang('the two agree.')
                        @else
                            — @lang('they do not agree.')
                        @endif
                    </div>

                    @if (abs($manual) > 0.004)
                        <small class="text-muted d-block mt-2">
                            @lang('A hand-written entry is invisible to the Profit &amp; Loss report, which reads the orders, expenses and payroll directly. That is what a manual entry is for, so it is allowed for above rather than counted as a disagreement.')
                        </small>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .is .num { text-align: right; white-space: nowrap; }
        .is code { font-size: .82rem; }
        .is tr.section th { background: rgba(127, 127, 127, .10); }
        .is tr.subtotal th { background: rgba(127, 127, 127, .16); }
        .is tfoot th { background: rgba(127, 127, 127, .20); font-size: 1.05rem; }
    </style>
@endpush
