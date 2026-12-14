@extends('admin.layouts.app', ['title' => 'Customer Due Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Customer Due Payment list
                <a href="{{ route('admin.customerduepayment.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Customer Due Payment</a>
            </h6>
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
@endsection


@include('components.select2')
