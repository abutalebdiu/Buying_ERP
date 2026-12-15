@extends('admin.layouts.app', ['title' => 'Customer & Supplier Report'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Customer & Supplier Report', 'url' => 'admin.reports.customersupplier', 'icon' => 'bi-people', 'filters' => $report_filters])

    <div class="card rpt-filters mb-3">
        <div class="card-body">
            @php [$rf, $rt] = array_map(fn ($d) => substr(trim($d), 0, 10), explode('to', $range_date)); @endphp
            <form method="GET" action="{{ route('admin.reports.customersupplier') }}" class="row g-2 align-items-end">
                <input type="hidden" name="start_date" value="{{ $rf }}">
                <input type="hidden" name="end_date" value="{{ $rt }}">
                <div class="col-6 col-md-4">
                    <label class="form-label" for="csType">@lang('Type')</label>
                    <select name="type" id="csType" class="form-select form-select-sm">
                        <option value="">@lang('All')</option>
                        <option value="customer" @selected(request('type') === 'customer')>@lang('Customers and buyers')</option>
                        <option value="supplier" @selected(request('type') === 'supplier')>@lang('Suppliers')</option>
                    </select>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label" for="csContact">@lang('Contact')</label>
                    <select name="contact" id="csContact" class="form-select form-select-sm">
                        <option value="all">@lang('All')</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(request('contact') == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i> @lang('Apply')</button>
                </div>
            </form>
        </div>
    </div>

    @include('report.inc.orders_not_sales')

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.customersupplier.table')
            </div>
        </div>
    </div>
@endsection
