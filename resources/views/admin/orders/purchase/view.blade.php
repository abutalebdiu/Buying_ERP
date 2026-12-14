@extends('admin.layouts.app', ['title' => 'Purchase list'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Purchase List')</h5></div></div>
            <div>
                <a href="{{ route('admin.purchase.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                        class="fa fa-plus"></i> @lang('New Purchase')</a>
            </div>
        </div>
        <div class="card-body">

            <x-ajax-table :url="route('admin.purchase.index')" id="purchaseTable" exports date-range
                          placeholder="PID, invoice no or supplier">
                <div class="col">
                    <select class="form-select" name="supplier_id" aria-label="{{ __('Supplier') }}">
                        <option value="">@lang('Select Supplier')</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>
                                {{ $supplier->company_name ?: $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>

        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
