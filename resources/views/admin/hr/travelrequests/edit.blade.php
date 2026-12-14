@extends('admin.layouts.app', ['title' => 'Edit Trip'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.hr.travelrequests.inc.form', ['item' => $travelrequest])
    </div>
@endsection
