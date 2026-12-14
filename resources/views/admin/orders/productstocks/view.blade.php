@extends('admin.layouts.app', ['title' => 'Product Stock List'])
@section('panel')
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h6 class="mb-0 text-capitalize">
            Product Stock List
        </h6>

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
@endsection
