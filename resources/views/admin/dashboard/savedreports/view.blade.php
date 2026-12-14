@extends('admin.layouts.app', ['title' => 'Saved Views'])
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
                        <h5 class="erp-title">@lang('Saved Views')</h5>
                        <div class="erp-sub">@lang('Your own views and those shared with everyone. Save one from a report page with Save This View.')</div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.savedview.index')" id="savedreportTable" exports
                              placeholder="View Name">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
