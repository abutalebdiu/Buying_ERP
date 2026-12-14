@extends('admin.layouts.app', ['title' => @$title])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">{{ $title ?? 'Supplier List' }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.suppliers.create') }}" class="btn btn-outline-primary btn-sm "><i
                        class="fa fa-plus"></i> Add New
                    Supplier</a>
                </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route($listRoute ?? 'admin.suppliers.all')" id="supplierTable" exports
                          placeholder="Company, name, email, phone or address">
            </x-ajax-table>
        </div>
        {{-- Pagination lives inside the ajax partial now, so it reloads with the
             table instead of going stale after a filter. --}}
    </div>
    </div>
@endsection
