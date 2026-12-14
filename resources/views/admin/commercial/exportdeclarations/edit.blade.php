@extends('admin.layouts.app', ['title' => 'Edit Bill of Export'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.exportdeclarations.inc.form', ['item' => $exportdeclaration])
    </div>
@endsection
