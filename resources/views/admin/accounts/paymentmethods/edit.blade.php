@extends('admin.layouts.app', ['title' => 'Edit Payment Method'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Payment Method"
                 :action="route('admin.paymentmethod.update', $paymentmethod->id)"
                 method="PUT"
                 :back="route('admin.paymentmethod.index')"
                 back-label="Payment Method List"
                 submit="Update"
                 size="col-xl-6">

        <x-form-field label="Name" name="name" width="col-12" required>
            <input class="form-control" type="text" name="name"
                   value="{{ old('name', $paymentmethod->name) }}" required>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
