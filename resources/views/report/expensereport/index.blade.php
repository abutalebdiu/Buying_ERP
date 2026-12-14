@extends('admin.layouts.app', ['title' => 'Expense Reports'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Expense Reports', 'url' => 'admin.reports.expensereport'])

    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-4">
            <div class="card h-100 mb-0 border-start border-3 border-primary">
                <div class="card-body">
                    <div class="text-muted small">@lang('Total Expenses')</div>
                    <div class="fs-5 fw-bold text-primary">{{ $money($report['total']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-4">
            <div class="card h-100 mb-0 border-start border-3 border-secondary">
                <div class="card-body">
                    <div class="text-muted small">@lang('Approved Expenses')</div>
                    <div class="fs-5 fw-bold">{{ $report['count'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card h-100 mb-0 border-start border-3 border-warning">
                <div class="card-body">
                    <div class="text-muted small">@lang('Not counted (pending or refused)')</div>
                    <div class="fs-5 fw-bold">{{ $report['not_counted_count'] }} &middot; {{ $money($report['not_counted_amount']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">
                @lang('Expenses') &mdash; {{ date('d M Y', strtotime($report['from'])) }} @lang('to') {{ date('d M Y', strtotime($report['to'])) }}
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                @include('report.expensereport.table')
            </div>
            <small class="text-muted">
                @lang('Only approved expenses are counted, by the day they happened, so the total is the same expense figure the Profit and Loss report shows.')
            </small>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .er .num { text-align: right; white-space: nowrap; }
        .er tfoot th { background: rgba(127, 127, 127, .12); }
    </style>
@endpush
