@extends('admin.layouts.app', ['title' => 'Purchese Return list'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Purchase Return List</h5></div></div>
            <div></div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.purchasereturn.index')" id="purchaseReturnTable" exports date-range
                          placeholder="Purchase id or supplier">
            </x-ajax-table>
            </div>
        </div>


        <x-destroy-confirmation-modal />
    </div>
    @endsection
