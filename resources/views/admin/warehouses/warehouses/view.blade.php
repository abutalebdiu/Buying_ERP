@extends('admin.layouts.app', ['title' => 'Warehouse List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Warehouse List
                <a href="{{ route('admin.warehouse.create') }}" class="btn btn-outline-primary btn-sm float-end"><i
                        class="fa fa-plus"></i> Add New Warehouse</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.warehouse.index')" id="warehouseTable" exports
                          placeholder="Name, mobile, email or contact">
            </x-ajax-table>
        </div>
    </div>
@endsection
