@extends('admin.layouts.app', ['title' => 'Stock Report'])
@section('panel')
    @include('report.inc.toolbar', [
        'title' => 'Stock Report',
        'icon' => 'bi-boxes',
        'period' => \App\Lib\ReportFormat::period(null, $as_of),
        'filters' => $report_filters,
        'printTrait' => 'admin.reports.stockreport',
    ])

    <div class="card rpt-filters mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.stockreport') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label" for="stockAsOf">@lang('As on')</label>
                    <input type="date" name="end_date" id="stockAsOf" class="form-control form-control-sm" value="{{ $as_of }}" required>
                    <input type="hidden" name="start_date" value="{{ $as_of }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="brand_id">@lang('Brand')</label>
                    <select name="brand_id" id="brand_id" class="form-select form-select-sm">
                        <option value="all">@lang('All')</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="category_id">@lang('Category')</label>
                    <select name="category_id" id="category_id" class="form-select form-select-sm">
                        <option value="all">@lang('All')</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="show_zero" value="1" id="showZero" @checked(request()->boolean('show_zero'))>
                        <label class="form-check-label" for="showZero">@lang('Show zero stock')</label>
                    </div>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-search"></i> @lang('Show')</button>
                    <a href="{{ route('admin.reports.stockreport') }}" class="btn btn-outline-secondary btn-sm">@lang('Reset')</a>
                </div>
            </form>
        </div>
    </div>

    @include('report.inc.orders_not_sales', ['stock' => true])

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.stockreport.table')
            </div>
            <small class="text-muted">@lang('Quantity and value on hand at the end of the chosen day, valued first in, first out, the same as the Inventory Valuation report.')</small>
        </div>
    </div>
@endsection
