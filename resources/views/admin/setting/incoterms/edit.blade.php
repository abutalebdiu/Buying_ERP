@extends('admin.layouts.app', ['title' => 'Edit Incoterm'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.setting.incoterms.inc.form', ['item' => $incoterm])
    </div>
@endsection
