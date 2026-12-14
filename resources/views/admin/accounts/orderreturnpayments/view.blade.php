@extends('admin.layouts.app', ['title' => 'Order Return Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">@lang('Order Return Payment List')
                <a href="{{ route('admin.orderreturnpayment.create') }}" class="btn btn-primary btn-sm float-end">
                    <i class="fa fa-plus"></i> @lang('New Return Payment')</a>
            </h5>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.orderreturnpayment.index')" id="orderReturnPaymentTable" exports date-range
                          placeholder="Customer, order no or note">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection
