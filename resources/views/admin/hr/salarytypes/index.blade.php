@extends('admin.layouts.app', ['title' => 'Salary Type List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Salary Type List</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.salarytype.create') }}" type="button" class="btn btn-primary btn-sm"> <i
                    class="bi bi-plus-circle"></i> Add New Salary Type</a>
                </div>
            </div>
            <div class="card-body">
            <x-ajax-table :url="route('admin.salarytype.index')" id="salaryTypeTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection
