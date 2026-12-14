@extends('admin.layouts.app', ['title' => 'Edit BOM Item'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.sample.bomitems.inc.form', ['item' => $bomitem])
    </div>
@endsection
