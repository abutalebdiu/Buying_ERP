@extends('admin.layouts.app', ['title' => 'Order Return list'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 text-capitalize">
                Order Return List
            </h6>
            <div></div>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.orderreturn.index')" id="orderReturnTable" exports date-range
                          placeholder="Order no or customer">
            </x-ajax-table>
        </div>
    </div>


    <x-destroy-confirmation-modal />
@endsection
