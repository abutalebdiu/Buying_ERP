@extends('admin.layouts.app', ['title' => 'Conveyance Allowance List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Conveyance Allowance list
                <a href="{{ route('admin.conveyanceallowance.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i> Add New Conveyance Allowance</a>
            </h6>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.conveyanceallowance.index')" id="conveyanceTable" exports date-range
                          placeholder="Employee or note">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
