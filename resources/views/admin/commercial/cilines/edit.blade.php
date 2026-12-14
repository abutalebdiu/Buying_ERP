@extends('admin.layouts.app', ['title' => 'Edit CI Line'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.cilines.inc.form', ['item' => $ciline])
    </div>
@endsection
