@extends('admin.layouts.app', ['title' => 'Add New Commission Invoice'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.realization.commissioninvoices.inc.form', ['item' => null])
    </div>
@endsection
