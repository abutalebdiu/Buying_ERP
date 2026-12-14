@extends('admin.layouts.app', ['title' => 'Bins'])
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
                        <h5 class="erp-title">@lang('Bins')</h5>
                        <div class="erp-sub">{{ $total }} @lang('records in total')</div>
                    </div>
                </div>
                @if (adminCan('admin.bin.create'))
                    <a href="{{ route('admin.bin.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('Add Bin')
                    </a>
                @endif
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.bin.index')" id="binTable" exports
                              placeholder="Bin Code, Bin Name">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
