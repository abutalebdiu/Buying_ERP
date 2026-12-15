@extends('admin.layouts.app', ['title' => $title])
@section('panel')
    @include('report.layouts.default', ['title' => $title, 'url' => $url, 'icon' => $icon, 'filters' => $report_filters])

    <div class="card rpt-filters mb-3">
        <div class="card-body">
            @php [$rf, $rt] = array_map(fn ($d) => substr(trim($d), 0, 10), explode('to', $range_date)); @endphp
            <form method="GET" action="{{ route($url) }}" class="row g-2 align-items-end">
                <input type="hidden" name="start_date" value="{{ $rf }}">
                <input type="hidden" name="end_date" value="{{ $rt }}">
                <div class="col-6 col-md-2">
                    <label class="form-label" for="refNo">{{ $side === 'purchase' ? __('Purchase No') : __('Invoice No') }}</label>
                    <input type="search" name="ref_no" id="refNo" class="form-control form-control-sm" value="{{ request('ref_no') }}">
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
                    <label class="form-label" for="viewAs">@lang('Show')</label>
                    <select name="view" id="viewAs" class="form-select form-select-sm">
                        <option value="lines">@lang('Every line')</option>
                        <option value="product" @selected($by_product)>@lang('By product')</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i> @lang('Apply')</button>
                </div>
            </form>
        </div>
    </div>

    @if ($side === 'sale')
        @include('report.inc.orders_not_sales')
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.productline.table')
            </div>
        </div>
    </div>
@endsection
