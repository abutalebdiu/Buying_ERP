@extends('admin.layouts.app', ['title' => 'Supplier Advance List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Supplier Advance list
                <a href="{{ route('admin.supplieradvance.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Supplier Advance</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.supplieradvance.index')" id="supplierAdvanceTable" exports date-range
                          placeholder="Supplier, note, method or account">
            </x-ajax-table>
        </div>
    </div>
@endsection
