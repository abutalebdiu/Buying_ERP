@extends('admin.layouts.app', ['title' => 'Employee Salary List'])
@section('panel')
    <!--breadcrumb-->
    <div class="page-breadcrumb d-flex align-items-center mb-2 border-bottom pb-2">
        <div>
            <h6 class="m-0">Employee Salary List</h6>
        </div>
        <div class="ms-auto">
            <a href="{{ route('admin.salarygenerate.create') }}" type="button" class="btn btn-primary btn-sm"> <i
                    class="bi bi-plus-circle"></i> Salary Process</a>
        </div>
    </div>
    <!--breadcrumb-->

    <div class="card">
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.salarygenerate.index')" id="salaryGenerateTable" exports
                          placeholder="Employee ID or name">
            </x-ajax-table>
        </div>
    </div>
@endsection
