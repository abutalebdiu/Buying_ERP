@extends('admin.layouts.app', ['title' => 'Edit Post Costing'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.finance.postcostings.inc.form', ['item' => $postcosting])
    </div>
@endsection
