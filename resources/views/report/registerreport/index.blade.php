@extends('admin.layouts.app', ['title' => 'Party Register'])
@section('panel')
    @include('report.layouts.default', ['title' => 'Party Register', 'url' => 'admin.reports.registerreport', 'icon' => 'bi-person-lines-fill', 'filters' => $report_filters])

    <div class="card rpt-filters mb-3">
        <div class="card-body">
            @php [$rf, $rt] = array_map(fn ($d) => substr(trim($d), 0, 10), explode('to', $range_date)); @endphp
            <form method="GET" action="{{ route('admin.reports.registerreport') }}" class="row g-2 align-items-end">
                <input type="hidden" name="start_date" value="{{ $rf }}">
                <input type="hidden" name="end_date" value="{{ $rt }}">
                <div class="col-6 col-md-4">
                    <label class="form-label" for="partyType">@lang('Type')</label>
                    <select name="type" id="partyType" class="form-select form-select-sm">
                        <option value="">@lang('All types')</option>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label" for="partyStatus">@lang('Status')</label>
                    <select name="status" id="partyStatus" class="form-select form-select-sm">
                        <option value="">@lang('All')</option>
                        <option value="active" @selected(request('status') === 'active')>@lang('Active')</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>@lang('Inactive')</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel"></i> @lang('Apply')</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include('report.registerreport.table')
            </div>
        </div>
    </div>
@endsection
