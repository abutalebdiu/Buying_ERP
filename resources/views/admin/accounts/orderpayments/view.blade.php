@extends('admin.layouts.app', ['title' => 'Customer Order Payment Receive list'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Customer Order Payment Receive List</h5></div></div>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.orderpayment.index')" id="orderPaymentTable" exports date-range
                          placeholder="Tnx no, customer or order no">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection

@include('components.select2')
