@extends('admin.layouts.app', ['title' => 'Add New Module Type'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Module Type"
                 :action="route('admin.moduletype.store')"
                 :back="route('admin.moduletype.index')"
                 back-label="Module Type List"
                 size="col-xl-8">

        <x-form-field label="Name" name="name" required>
            <input class="form-control" type="text" name="name" value="{{ old('name') }}" required>
        </x-form-field>

        <x-form-field label="Short Code" name="short_code" required>
            <input class="form-control" type="text" name="short_code" value="{{ old('short_code') }}" required>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
