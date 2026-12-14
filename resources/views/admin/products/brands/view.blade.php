@extends('admin.layouts.app', ['title' => 'Product brands List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Product brands List
                <a href="{{ route('admin.productbrand.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New brands</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.productbrand.index')" id="brandTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>


@endsection
