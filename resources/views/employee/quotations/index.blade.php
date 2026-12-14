@extends('employee.layouts.app')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="mb-0">@lang('My Quotations')</h6>
            <a href="{{ route('employee.quotation.create') }}" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> @lang('New Quotation')
            </a>
        </div>
        <div class="card-body">
            {{-- Wired by assets/admin/js/app.js from the data attributes alone --}}
            <form action="{{ route('employee.quotation.index') }}" method="GET" id="quotationSearch"
                  data-ajax-table-form data-target="#quotationTable">
                <div class="row row-cols-1 row-cols-md-4 mb-3 g-2">
                    <div class="col">
                        <select name="approval_status" class="form-control">
                            <option value="">@lang('All statuses')</option>
                            @foreach (['Pending', 'Approved', 'Rejected'] as $status)
                                <option value="{{ $status }}" @selected(request('approval_status') === $status)>
                                    {{ __($status) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col">
                        <select name="pagination" class="form-control"
                                data-ajax-table-perpage data-target="#quotationTable">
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

            <div class="table-responsive" id="quotationTable"
                 data-ajax-table
                 data-url="{{ route('employee.quotation.index') }}"
                 data-form="#quotationSearch"></div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ asset('assets/admin/js/app.js') }}"></script>
@endpush
