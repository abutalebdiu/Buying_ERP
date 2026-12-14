@extends('admin.layouts.app', ['title' => 'Edit Compliance Audit'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.sourcing.complianceaudits.inc.form', ['item' => $complianceaudit])
    </div>
@endsection
