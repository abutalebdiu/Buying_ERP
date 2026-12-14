@extends('admin.layouts.app', ['title' => 'Order list'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 text-capitalize">
                Order List
            </h6>
            <div>
                <a href="{{ route('admin.order.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                        class="fa fa-plus"></i> New Order</a>
            </div>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.order.index')" id="orderTable" exports date-range
                          placeholder="Invoice no, OID or customer">
            </x-ajax-table>
        </div>
    </div>


    <x-destroy-confirmation-modal />
@endsection

@include('components.select2')
