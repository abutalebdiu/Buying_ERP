@extends('admin.layouts.app', ['title' => 'Add New Customer'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.partials.party_form', ['party' => 'customer', 'user' => null])
    </div>
@endsection
