@extends('admin.layouts.app',['title'=>'Employee Loan List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Employee Loan List</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.loan.create') }}" class="btn btn-outline-primary btn-sm "> <i
                        class="bi bi-plus"></i> Add New Loan</a>
                </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.loan.index')" id="loanTable" exports date-range
                          placeholder="Employee, note or account">
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection
