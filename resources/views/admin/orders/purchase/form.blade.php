@extends('admin.layouts.app', ['title' => $purchase->exists ? 'Edit Purchase' : 'Add New Purchase'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $supplierId = old('supplier_id', $purchase->supplier_id);
        $supplier = $supplierId ? \App\Models\User::where('type', 'supplier')->find($supplierId) : null;
    @endphp

    <form action="{{ $purchase->exists ? route('admin.purchase.update', $purchase->id) : route('admin.purchase.store') }}"
        method="POST" id="documentForm" data-priced="1" data-mode="purchase" novalidate>
        @csrf

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $purchase->exists ? __('Edit Purchase') . ' ' . $purchase->pid : __('Add New Purchase') }}</h5></div></div>
                <a href="{{ route('admin.purchase.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Purchase List')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-5">
                        @include('admin.orders.documents.party', [
                            'name' => 'supplier_id',
                            'label' => 'Supplier',
                            'url' => route('admin.purchase.searchSupplier'),
                            'selected' => $supplier ? \App\Lib\DocumentSearch::customer($supplier) : null,
                            'createUrl' => route('admin.suppliers.create'),
                        ])
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label" for="reference_invoice_no">@lang('Supplier Invoice No')</label>
                        <input class="form-control" type="text" id="reference_invoice_no" name="reference_invoice_no"
                            maxlength="100" value="{{ old('reference_invoice_no', $purchase->reference_invoice_no) }}">
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label" for="media">@lang('Reference Name')</label>
                        <input class="form-control" type="text" id="media" name="media" maxlength="255"
                            value="{{ old('media', $purchase->media) }}">
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="date" name="date" required
                            value="{{ old('date', $purchase->date ?: date('Y-m-d')) }}">
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.items', ['priced' => true, 'showCost' => false, 'url' => route('admin.purchase.searchProduct')])

        <div class="row">
            <div class="col-lg-6">
                @include('admin.orders.documents.note', ['document' => $purchase])
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">@lang('Summary')</h6></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <span>@lang('Sub Total')</span><strong id="subTotal">0.00</strong>
                        </div>
                        @foreach (['discount' => 'Discount', 'ait' => 'AIT', 'vat' => 'VAT', 'transport_cost' => 'Transport Cost'] as $key => $label)
                            <div class="row g-2 align-items-center mb-2">
                                <label class="col-6 col-form-label" for="{{ $key }}">{{ __($label) }}</label>
                                <div class="col-6">
                                    <input type="number" step="0.01" min="0" name="{{ $key }}" id="{{ $key }}"
                                        class="form-control text-end @error($key) is-invalid @enderror"
                                        value="{{ old($key, (float) $purchase->$key) }}">
                                </div>
                            </div>
                        @endforeach
                        <small class="text-muted d-block">@lang('Enter the amounts as they appear on the supplier invoice.')</small>
                        <div class="d-flex justify-content-between border-top pt-3 mt-3 fs-5">
                            <strong>@lang('Grand Total')</strong><strong id="grandTotal">0.00</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.terms', [
            'type' => 'purchase', 'document' => $purchase, 'field' => 'terms', 'heading' => 'Terms & Conditions',
        ])

        @include('admin.orders.documents.actions', ['back' => route('admin.purchase.index')])
    </form>
    </div>
@endsection

@include('admin.orders.documents.assets', [
    'items' => \App\Lib\DocumentFormData::items($purchase->purchasedetail, old('_token') ? old('items', []) : null),
])
