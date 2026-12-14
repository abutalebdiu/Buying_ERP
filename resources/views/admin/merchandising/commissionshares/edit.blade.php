@extends('admin.layouts.app', ['title' => 'Edit Commission Share'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.merchandising.commissionshares.inc.form', ['item' => $commissionshare])
    </div>
@endsection
