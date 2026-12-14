@extends('admin.layouts.app', ['title' => 'Edit Documents to Bank'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.lc.lcdocumentsubmissions.inc.form', ['item' => $lcdocumentsubmission])
    </div>
@endsection
