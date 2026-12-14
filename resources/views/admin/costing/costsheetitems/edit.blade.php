@extends('admin.layouts.app', ['title' => 'Edit Cost Sheet Item'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.costing.costsheetitems.inc.form', ['item' => $costsheetitem])
    </div>
@endsection
