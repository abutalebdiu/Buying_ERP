@extends('admin.layouts.app', ['title' => 'Edit Certificate of Origin'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.coorecords.inc.form', ['item' => $coorecord])
    </div>
@endsection
