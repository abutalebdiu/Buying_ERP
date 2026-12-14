@extends('admin.layouts.app', ['title' => 'Balance Sheet'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Balance Sheet', 'url' => 'admin.reports.balancesheet'])

    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @unless ($report['balanced'])
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            <strong>@lang('The two sides do not meet.')</strong>
            @lang('Assets come to') {{ $money($report['assets']) }},
            @lang('liabilities and equity to') {{ $money($report['liabilities'] + $report['equity']) }} —
            @lang('a difference of') <strong>{{ $money(abs($report['difference'])) }}</strong>.
            @lang('Check the') <a href="{{ route('admin.reports.trialbalance') }}" class="alert-link">@lang('Trial Balance')</a>,
            @lang('which names the entry at fault.')
        </div>
    @endunless

    <div class="row g-3 mb-3">
        @foreach ([
            ['Total Assets', $report['assets'], 'primary', 'bi-box-seam'],
            ['Liabilities', $report['liabilities'], 'warning', 'bi-arrow-up-right'],
            ['Equity', $report['equity'], 'info', 'bi-person-badge'],
            ['Difference', abs($report['difference']), $report['balanced'] ? 'success' : 'danger', 'bi-scales'],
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
                <i class="bi bi-clipboard-data"></i> @lang('Balance Sheet') —
                @lang('as at') {{ date('d M Y', strtotime($report['as_at'])) }}
            </h6>
        </div>
        <div class="card-body">
            <div class="row justify-content-center">
                <div class="col-xl-10">
                    <div class="table-responsive">
                        @include('report.statements.sheet_table', ['linked' => true])
                    </div>
                    <small class="text-muted">
                        @lang("This period's profit has not been closed into Retained Earnings yet — that happens at the year end — so it is shown on its own line in Equity. Every figure here is the Trial Balance's closing balance for the same account.")
                    </small>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .bs .num { text-align: right; white-space: nowrap; }
        .bs code { font-size: .82rem; }
        .bs tr.section th { background: rgba(127, 127, 127, .14); }
        .bs tr.group td { background: rgba(127, 127, 127, .06); font-weight: 600; }
        .bs tfoot th { background: rgba(127, 127, 127, .14); }
    </style>
@endpush
