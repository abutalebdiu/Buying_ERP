@extends('admin.layouts.app', ['title' => 'Commission Received'])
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
                        <h5 class="erp-title">@lang('Commission Received')</h5>
                        <div class="erp-sub">{{ $total }} @lang('records in total')</div>
                    </div>
                </div>
                @if (adminCan('admin.commissionreceipt.create'))
                    <a href="{{ route('admin.commissionreceipt.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('Add Commission Received')
                    </a>
                @endif
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.commissionreceipt.index')" id="commissionreceiptTable" exports
                              placeholder="Bank Ref. / Swift No.">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
