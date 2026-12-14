@extends('admin.layouts.app', ['title' => 'Export LCs'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-table"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Export LCs')</h5>
                        <div class="erp-sub">{{ $total }} @lang('records in total')</div>
                    </div>
                </div>
                @if (adminCan('admin.lc.create'))
                    <a href="{{ route('admin.lc.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('Add LC')
                    </a>
                @endif
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.lc.index')" id="lcTable" exports
                              placeholder="LC No., Issuing Bank">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
