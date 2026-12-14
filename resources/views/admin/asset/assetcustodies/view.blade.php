@extends('admin.layouts.app', ['title' => 'Asset Handovers'])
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
                        <h5 class="erp-title">@lang('Asset Handovers')</h5>
                        <div class="erp-sub">{{ $total }} @lang('records in total')</div>
                    </div>
                </div>
                @if (adminCan('admin.assetcustody.create'))
                    <a href="{{ route('admin.assetcustody.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('Add Asset Handover')
                    </a>
                @endif
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.assetcustody.index')" id="assetcustodyTable" exports
                              placeholder="Kept At, Purpose, Return Note">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
