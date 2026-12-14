@extends('admin.layouts.app', ['title' => 'Customer List'])
@section('panel')
    <div class="card">
        <div class="card-header py-3">
            <h6 class="mb-0">{{ $title ?? 'All Customers' }}
                <a href="{{ route('admin.customers.create') }}" class="btn btn-outline-primary btn-sm float-end">
                    <i class="fa fa-plus"></i> Add New Customer
                </a>
            </h6>
        </div>
        <div class="card-body">
            {{-- Filter + per-page + pagination are wired by assets/admin/js/app.js
                 from the data attributes; no page-specific script needed. --}}
            <form action="{{ route($listRoute ?? 'admin.customers.all') }}" method="GET" id="customerSearch"
                  data-ajax-table-form data-target="#customerTable">
                <div class="row row-cols-1 row-cols-md-5 mb-3 g-2">
                    <div class="col">
                        <input type="text" name="company_name" class="form-control"
                               value="{{ request('company_name') }}" placeholder="@lang('Company Name')">
                    </div>
                    <div class="col">
                        <input type="text" name="name" class="form-control"
                               value="{{ request('name') }}" placeholder="@lang('Customer Name')">
                    </div>
                    <div class="col">
                        <input type="text" name="mobile" class="form-control"
                               value="{{ request('mobile') }}" placeholder="@lang('Mobile')">
                    </div>
                    <div class="col">
                        <select name="pagination" class="form-control" aria-label="{{ __('Rows per page') }}"
                                data-ajax-table-perpage data-target="#customerTable">
                            @foreach (\App\Traits\AjaxTable::$perPageOptions as $option)
                                <option value="{{ $option }}" @selected((string) request('pagination', 50) === (string) $option)>
                                    {{ $option === 'All' ? __('All') : $option }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col">
                        <input type="text" name="search" class="form-control"
                               value="{{ request('search') }}" placeholder="@lang('Search anything')">
                    </div>
                    <div class="col">
                        <button type="submit" class="btn btn-primary">@lang('Search')</button>
                        {{-- name="pdf"/"excel" are passed straight through as real submits so the file downloads --}}
                        <button type="submit" name="pdf" value="1" class="btn btn-info">@lang('PDF')</button>
                        <button type="submit" name="excel" value="1" class="btn btn-success">@lang('Excel')</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive" id="customerTable"
                 data-ajax-table
                 data-url="{{ route($listRoute ?? 'admin.customers.all') }}"
                 data-form="#customerSearch"></div>
        </div>
    </div>
@endsection
