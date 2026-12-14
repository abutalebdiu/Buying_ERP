@extends('admin.layouts.app', ['title' => 'Edit GRN'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.inventory.grns.inc.form', ['item' => $grn])
    </div>
@endsection
