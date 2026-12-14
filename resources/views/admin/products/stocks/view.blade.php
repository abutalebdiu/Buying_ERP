@extends('admin.layouts.app', ['title' => 'Stock List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Stock List
                <a href="{{ route('admin.stock.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Stock</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.stock.index')" id="stockTable" exports
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>

    
@endsection
