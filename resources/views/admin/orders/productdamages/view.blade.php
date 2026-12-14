@extends('admin.layouts.app', ['title' => 'Damage Product List'])
@section('panel')
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h6 class="mb-0 text-capitalize">
            Damage Product List
        </h6>

        <div>
            <a href="{{ route('admin.productdamage.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                    class="fa fa-plus"></i> Add Damage Product</a>
        </div>
    </div>
    <div class="card-body">
        <x-ajax-table :url="route('admin.productdamage.index')" id="productDamageTable" exports
                          placeholder="Product or reason">
            </x-ajax-table>
    </div>
</div>


<x-destroy-confirmation-modal />
@endsection
