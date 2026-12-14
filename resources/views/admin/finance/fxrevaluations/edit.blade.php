@extends('admin.layouts.app', ['title' => 'Edit FX Revaluation'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.finance.fxrevaluations.inc.form', ['item' => $fxrevaluation])
    </div>
@endsection
