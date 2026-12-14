@extends('admin.layouts.app', ['title' => 'Edit Buyer Visit Member'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.crm.buyervisitmembers.inc.form', ['item' => $buyervisitmember])
    </div>
@endsection
