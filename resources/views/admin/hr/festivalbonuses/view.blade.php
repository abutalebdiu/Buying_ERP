@extends('admin.layouts.app', ['title' => 'Festival Bonus'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Festival Bonus')</h5></div></div>
            <a href="{{ route('admin.festivalbonus.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> @lang('New Occasion')
            </a>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.festivalbonus.index')" id="festivalBonusTable" exports date-range
                          placeholder="Occasion name, note or year" />
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
