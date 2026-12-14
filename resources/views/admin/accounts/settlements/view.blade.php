@extends('admin.layouts.app', ['title' => $label . ' Settlement List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">{{ __($label . ' Settlement List') }}</h5></div></div>
            <a href="{{ route($prefix . '.create') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-plus"></i> @lang('New Settlement')
            </a>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route($prefix . '.index')" id="settlementTable" exports date-range
                          placeholder="Tnx no, name or note">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
