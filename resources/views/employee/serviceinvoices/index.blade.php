@extends('employee.layouts.app')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">@lang('My Service Bills')</h6>
            <a href="{{ route('employee.serviceinvoice.create') }}" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> @lang('New Service Bill')
            </a>
        </div>
        <div class="card-body">
            <form action="{{ route('employee.serviceinvoice.index') }}" method="GET" id="serviceinvoiceSearch"
                  data-ajax-table-form data-target="#serviceinvoiceTable">
                <div class="row row-cols-1 row-cols-md-4 mb-3 g-2">
                    <div class="col">
                        <select name="approval_status" class="form-control">
                            <option value="">@lang('All statuses')</option>
                            @foreach (['Pending', 'Approved', 'Rejected'] as $status)
                                <option value="{{ $status }}" @selected(request('approval_status') === $status)>{{ __($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col">
                        <select name="pagination" class="form-control" data-ajax-table-perpage data-target="#serviceinvoiceTable">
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

            <div class="table-responsive" id="serviceinvoiceTable"
                 data-ajax-table
                 data-url="{{ route('employee.serviceinvoice.index') }}"
                 data-form="#serviceinvoiceSearch"></div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ asset('assets/admin/js/app.js') }}"></script>
@endpush
