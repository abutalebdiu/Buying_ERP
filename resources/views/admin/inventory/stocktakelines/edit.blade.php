@extends('admin.layouts.app', ['title' => 'Edit Stock Count Line'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.inventory.stocktakelines.inc.form', ['item' => $stocktakeline])
    </div>
@endsection
