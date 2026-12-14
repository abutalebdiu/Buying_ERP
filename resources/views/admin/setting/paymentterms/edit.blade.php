@extends('admin.layouts.app', ['title' => 'Edit Payment Term'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.setting.paymentterms.inc.form', ['item' => $paymentterm])
    </div>
@endsection
