@extends('admin.layouts.app', ['title' => 'Edit Arrear'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Arrear Salary" :action="route('admin.arrearsalary.update', $arrear->id)" method="PUT"
                 :back="route('admin.arrearsalary.index')" submit="Update Arrear" size="col-xl-9">

        @include('admin.hr.arrears.inc.form', ['arrear' => $arrear])

    </x-form-card>
    </div>
@endsection
