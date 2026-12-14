@extends('admin.layouts.app', ['title' => 'Edit Arrear'])

@section('panel')
    <x-form-card title="Edit Arrear Salary" :action="route('admin.arrearsalary.update', $arrear->id)" method="PUT"
                 :back="route('admin.arrearsalary.index')" submit="Update Arrear" size="col-xl-9">

        @include('admin.hr.arrears.inc.form', ['arrear' => $arrear])

    </x-form-card>
@endsection
