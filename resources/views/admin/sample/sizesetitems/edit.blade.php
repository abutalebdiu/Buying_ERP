@extends('admin.layouts.app', ['title' => 'Edit Size Set Item'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.sample.sizesetitems.inc.form', ['item' => $sizesetitem])
    </div>
@endsection
