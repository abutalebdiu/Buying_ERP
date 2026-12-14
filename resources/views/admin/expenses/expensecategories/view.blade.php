@extends('admin.layouts.app', ['title' => 'Expense Category List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Expense Category List')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.expensecategory.create') }}" class="btn btn-primary btn-sm "> <i
                        class="fa fa-plus"></i> @lang('Add New Category')</a>
                </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.expensecategory.index')" id="expenseCategoryTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />

    @push('breadcrumb-plugins')
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.expensecategory.create') }}" class="btn btn-sm btn-outline-primary">@lang('Add New Expense Category')</a>
        </div>
    @endpush
    </div>
@endsection
