@extends('admin.layouts.app', ['title' => 'Edit Module Type'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Module Type"
                 :action="route('admin.moduletype.update', $moduletype->id)"
                 method="PUT"
                 :back="route('admin.moduletype.index')"
                 back-label="Module Type List"
                 submit="Update"
                 size="col-xl-8">

        <x-form-field label="Name" name="name" required>
            <input class="form-control" type="text" name="name"
                   value="{{ old('name', $moduletype->name) }}" required>
        </x-form-field>

        <x-form-field label="Short Code" name="short_code" required>
            <input class="form-control" type="text" name="short_code"
                   value="{{ old('short_code', $moduletype->short_code) }}" required>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
