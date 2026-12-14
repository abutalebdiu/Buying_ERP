@extends('admin.layouts.app', ['title' => 'Provident Fund Control Account'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    <div class="alert alert-{{ $control['agrees'] ? 'success' : 'danger' }}">
        <i class="bi {{ $control['agrees'] ? 'bi-check2-circle' : 'bi-exclamation-triangle' }}"></i>
        @if ($control['agrees'])
            @lang('The books agree with every member’s balance.')
        @else
            @lang('The books do not agree with the members’ balances. The rows with a difference are listed below.')
        @endif
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-check2-square"></i></span><div><h5 class="erp-title">@lang('Control Account')</h5></div></div>
        </div>
        <div class="card-body">
            @include('admin.hr.providentfunds.inc.report_bar')
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include($table)
            </div>
        </div>
    </div>
    </div>
@endsection

@include('admin.hr.providentfunds.inc.report_style')
