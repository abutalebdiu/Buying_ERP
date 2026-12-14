@extends('admin.layouts.app', ['title' => 'Customer Due Payment List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Customer Due Payment list</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.customerduepayment.create') }}" class="btn btn-outline-primary btn-sm "> <i
                        class="fa fa-plus"></i> Add New Customer Due Payment</a>
                </div>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.customerduepayment.index')" id="customerDuePaymentTable" exports date-range
                          placeholder="Customer, note, method or account">
                <div class="col">
                    <select class="form-select" name="customer_id" aria-label="{{ __('Customer') }}">
                        <option value="">@lang('Select Customer')</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(request('customer_id') == $customer->id)>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection


@include('components.select2')
