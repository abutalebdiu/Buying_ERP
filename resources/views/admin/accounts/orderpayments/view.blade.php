@extends('admin.layouts.app', ['title' => 'Customer Order Payment Receive list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Customer Order Payment Receive List  </h5>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.orderpayment.index')" id="orderPaymentTable" exports date-range
                          placeholder="Tnx no, customer or order no">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection

@include('components.select2')
