@extends('admin.layouts.app', ['title' => 'Edit Order Size Breakdown'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.merchandising.ordersizebreakdowns.inc.form', ['item' => $ordersizebreakdown])
    </div>
@endsection
