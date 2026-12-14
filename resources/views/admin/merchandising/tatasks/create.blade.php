@extends('admin.layouts.app', ['title' => 'Add New T&A Task'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.merchandising.tatasks.inc.form', ['item' => null])
    </div>
@endsection
