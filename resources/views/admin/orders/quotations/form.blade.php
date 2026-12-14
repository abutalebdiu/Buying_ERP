@extends('admin.layouts.app', ['title' => $quotation->exists ? 'Edit Quotation' : 'Add New Quotation'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $customerId = old('customer_id', $quotation->customer_id);
        $customer = $customerId ? \App\Models\User::where('type', 'customer')->find($customerId) : null;
    @endphp

    <form action="{{ $quotation->exists ? route('admin.quotation.update', $quotation->id) : route('admin.quotation.store') }}"
        method="POST" id="documentForm" data-priced="1" novalidate>
        @csrf
        @if ($quotation->exists)
            @method('PUT')
        @endif

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $quotation->exists ? __('Edit Quotation') . ' ' . $quotation->qid : __('Add New Quotation') }}</h5></div></div>
                <a href="{{ route('admin.quotation.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Quotation List')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-5">
                        @include('admin.orders.documents.party', [
                            'name' => 'customer_id',
                            'label' => 'Customer',
                            'url' => route('admin.quotations.searchCustomer'),
                            'selected' => $customer
                                ? \App\Lib\DocumentSearch::customer($customer) + ['due' => round((float) $customer->receivable($customer->id), 2)]
                                : null,
                            'createUrl' => route('admin.customers.create'),
                        ])
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label" for="media">@lang('Reference Name')</label>
                        <input class="form-control" type="text" id="media" name="media" maxlength="255"
                            value="{{ old('media', $quotation->media) }}">
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="date" name="date" required
                            value="{{ old('date', $quotation->date ?: date('Y-m-d')) }}">
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.items', ['priced' => true, 'url' => route('admin.quotations.searchProduct')])

        <div class="row">
            <div class="col-lg-6">
                @include('admin.orders.documents.note', ['document' => $quotation])
            </div>
            <div class="col-lg-6">
                @include('admin.orders.documents.totals', ['document' => $quotation, 'defaultType' => 'Fixed'])
            </div>
        </div>

        @include('admin.orders.documents.terms', [
            'type' => 'quotation', 'document' => $quotation, 'field' => 'terms', 'heading' => 'Terms & Conditions',
        ])

        @include('admin.orders.documents.actions', ['back' => route('admin.quotation.index')])
    </form>
    </div>
@endsection

@include('admin.orders.documents.assets', [
    'items' => \App\Lib\DocumentFormData::items($quotation->quotationdetail, old('_token') ? old('items', []) : null),
])
