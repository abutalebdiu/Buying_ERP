@extends('admin.layouts.app', ['title' => 'Edit Party Bank Account'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.crm.partybankaccounts.inc.form', ['item' => $partybankaccount])
    </div>
@endsection
