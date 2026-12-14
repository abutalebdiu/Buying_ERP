@extends('admin.layouts.app', ['title' => 'Cash Flow Statement'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Cash Flow Statement', 'url' => 'admin.reports.cashflow'])

    @unless ($report['balanced'])
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-octagon"></i>
            <strong>@lang('The statement does not meet the cash balance.')</strong>
            @lang('Difference'): {{ number_format(abs($report['difference']), 2) }}.
            @lang('Check the') <a href="{{ route('admin.reports.trialbalance') }}" class="alert-link">@lang('Trial Balance')</a>.
        </div>
    @endunless

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.cashflow.table', ['linked' => true])
            </div>
            <small class="text-muted">
                @lang('Direct method, from the journal. Cash is every account under Cash & Bank; tax withheld at source is not cash. Moving money between two cash accounts does not appear. A minus figure is money going out.')
            </small>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .cf .num { text-align: right; white-space: nowrap; }
        .cf .section th { background: rgba(127, 127, 127, .08); }
        .cf tfoot th { background: rgba(127, 127, 127, .14); }
    </style>
@endpush
