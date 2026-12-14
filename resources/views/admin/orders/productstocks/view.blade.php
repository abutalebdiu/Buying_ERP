@extends('admin.layouts.app', ['title' => 'Product Stock List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Product Stock List</h5></div></div>

        <div>
            <a href="{{ route('admin.productstock.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                    class="fa fa-plus"></i> Add New Stock</a>
        </div>
    </div>
    <div class="card-body">
        <x-ajax-table :url="route('admin.productstock.index')" id="productStockTable" exports
                          placeholder="Product">
            </x-ajax-table>
    </div>
</div>


<x-destroy-confirmation-modal />
    </div>
@endsection
