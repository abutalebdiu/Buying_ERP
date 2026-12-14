@extends('admin.layouts.app', ['title' => 'Login History'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">@lang('Sign-ins, failures and sign-outs')</h5></div></div>
            <div class="d-flex gap-2">
                @include('admin.board.partials.views', ['code' => 'auditlog.logins'])
                <a href="{{ route('admin.auditlog.index') }}" class="btn btn-outline-primary btn-sm">@lang('Audit Log')</a>
            </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.auditlog.logins')" id="loginTable" exports dateRange
                placeholder="User, IP or result">
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection
