@extends('admin.layouts.app', ['title' => 'Seasons'])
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
                        <h5 class="erp-title">@lang('Seasons')</h5>
                        <div class="erp-sub">{{ $total }} @lang('records in total')</div>
                    </div>
                </div>
                @if (adminCan('admin.season.create'))
                    <a href="{{ route('admin.season.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> @lang('Add Season')
                    </a>
                @endif
            </div>
            <div class="card-body">
                <x-ajax-table :url="route('admin.season.index')" id="seasonTable" exports
                              placeholder="Code, Name">
                </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
