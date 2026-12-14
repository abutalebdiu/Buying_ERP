@extends('admin.layouts.app', ['title' => 'Edit Recovery from Factory'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.claim.factoryrecoveries.inc.form', ['item' => $factoryrecovery])
    </div>
@endsection
