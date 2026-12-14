@extends('admin.layouts.app', ['title' => 'Salary Type List'])
@section('panel')
    <div class="page-breadcrumb d-flex align-items-center mb-2 border-bottom pb-2">
        <div>
            <h6 class="m-0">Salary Type List</h6>
        </div>
        <div class="ms-auto">
            <a href="{{ route('admin.salarytype.create') }}" type="button" class="btn btn-primary btn-sm"> <i
                    class="bi bi-plus-circle"></i> Add New Salary Type</a>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <x-ajax-table :url="route('admin.salarytype.index')" id="salaryTypeTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>
@endsection
