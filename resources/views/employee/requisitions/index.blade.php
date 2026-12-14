@extends('employee.layouts.app')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">@lang('My Requisitions')</h6>
            <a href="{{ route('employee.requisition.create') }}" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> @lang('New Requisition')
            </a>
        </div>
        <div class="card-body">
            <p class="small text-muted mb-2">@lang('Showing today and yesterday. Choose dates to see older records.')</p>
            <form action="{{ route('employee.requisition.index') }}" method="GET" id="requisitionSearch"
                  data-ajax-table-form data-target="#requisitionTable">
                <div class="row row-cols-1 row-cols-md-5 mb-3 g-2">
                    <div class="col">
                        <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"
                               aria-label="@lang('Start date')">
                    </div>
                    <div class="col">
                        <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"
                               aria-label="@lang('End date')">
                    </div>
                    <div class="col">
                        <select name="approval_status" class="form-control">
                            <option value="">@lang('All statuses')</option>
                            @foreach (['Pending', 'Approved', 'Rejected'] as $status)
                                <option value="{{ $status }}" @selected(request('approval_status') === $status)>{{ __($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col">
                        <select name="pagination" class="form-control" data-ajax-table-perpage data-target="#requisitionTable">
                            @foreach (\App\Traits\AjaxTable::$perPageOptions as $option)
                                <option value="{{ $option }}" @selected((string) request('pagination', 50) === (string) $option)>
                                    {{ $option === 'All' ? __('All') : $option }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col">
                        <button type="submit" class="btn btn-primary">@lang('Filter')</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive" id="requisitionTable"
                 data-ajax-table
                 data-url="{{ route('employee.requisition.index') }}"
                 data-form="#requisitionSearch"></div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ asset('assets/admin/js/app.js') }}"></script>
@endpush
