@extends('admin.layouts.app', ['title' => 'Add Arrear'])

@section('panel')
    <x-form-card title="Add Arrear Salary" :action="route('admin.arrearsalary.store')"
                 :back="route('admin.arrearsalary.index')" submit="Save Arrear" size="col-xl-9">

        @include('admin.hr.arrears.inc.form')

    </x-form-card>
@endsection
