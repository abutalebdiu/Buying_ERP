@extends('admin.layouts.app', ['title' => 'Stock Adjustment Report'])
@section('panel')
    @include('report.layouts.default', [
        'title' => 'Stock Adjustment Report',
        'url' => 'admin.reports.stockadjustment',
        'icon' => 'bi-sliders',
        'filters' => $report_filters,
    ])

    <div class="card rpt-filters mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.stockadjustment') }}" class="row g-2 align-items-end">
                @php [$rf, $rt] = array_map(fn ($d) => substr(trim($d), 0, 10), explode('to', $range_date)); @endphp
                <input type="hidden" name="start_date" value="{{ $rf }}">
                <input type="hidden" name="end_date" value="{{ $rt }}">
                @include('report.inc.product_filters')
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.stockadjustment.table')
            </div>
        </div>
    </div>
@endsection
