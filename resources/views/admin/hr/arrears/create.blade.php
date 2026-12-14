@extends('admin.layouts.app', ['title' => 'Add Arrear'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add Arrear Salary" :action="route('admin.arrearsalary.store')"
                 :back="route('admin.arrearsalary.index')" submit="Save Arrear" size="col-xl-9">

        @include('admin.hr.arrears.inc.form')

    </x-form-card>
    </div>
@endsection
