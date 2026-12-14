@extends('admin.layouts.app', ['title' => 'Product Category List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Product Category List
                <a href="{{ route('admin.productcategory.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add Nbrandsew Category</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.productcategory.index')" id="categoryTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>


@endsection
