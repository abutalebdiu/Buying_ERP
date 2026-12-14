@extends('admin.layouts.app', ['title' => 'Add New UOM'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.setting.uoms.inc.form', ['item' => null])
    </div>
@endsection
