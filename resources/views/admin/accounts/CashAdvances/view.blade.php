@extends('admin.layouts.app', ['title' => 'Cash Advances List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Cash Advances List</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.cashadvance.create') }}" class="btn btn-primary btn-sm "><i
                        class="fa fa-plus"></i> Add Cash Advance Account</a>
                </a>
                </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.cashadvance.index')" id="cashAdvanceTable" exports
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection
