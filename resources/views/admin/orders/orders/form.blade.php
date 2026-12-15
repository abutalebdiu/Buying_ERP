@extends('admin.layouts.app', ['title' => $order->exists ? 'Edit Sale Order' : 'Add New Order'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $customerId = old('customer_id', $order->customer_id);
        $customer = $customerId ? \App\Models\User::where('type', 'customer')->find($customerId) : null;
        $referenceId = old('reference_id', $order->reference_id);
        $locked = $order->isLocked();
    @endphp

    <form action="{{ $order->exists ? route('admin.order.update', $order->id) : route('admin.order.store') }}"
        method="POST" id="documentForm" data-priced="1" @if ($locked) data-locked="1" @endif novalidate>
        @csrf
        @if ($order->exists)
            @method('PUT')
        @endif

        @include('admin.orders.documents.errors')

        @if ($locked)
            <div class="alert alert-warning" role="alert">
                <i class="bi bi-lock"></i> {{ __($order->lockedMessage()) }}
                @lang('Invoice and PO numbers, notes and terms can still be changed.')
            </div>
        @endif

        @if (!$order->exists && ($quotationId = old('quotation_id', $order->quotation_id)))
            <input type="hidden" name="quotation_id" value="{{ $quotationId }}">
            <div class="alert alert-info">
                @lang('Created from quotation')
                <a href="{{ route('admin.quotation.show', $quotationId) }}" target="_blank" rel="noopener" class="alert-link">
                    {{ \App\Models\Order\Quotation::whereKey($quotationId)->value('qid') }}</a>.
                @lang('Check the details, add invoice and PO numbers, then save.')
            </div>
        @endif

        @if (!$order->exists && ($copyId = old('copy_from', $copyFrom?->id)))
            <input type="hidden" name="copy_from" value="{{ $copyId }}">
            <div class="alert alert-info">
                @lang('Copy of order')
                <a href="{{ route('admin.ordermerch.show', $copyId) }}" target="_blank" rel="noopener" class="alert-link">{{ \App\Models\Order\Order::whereKey($copyId)->value('oid') }}</a>.
                @lang('Change the quantities and dates, add the new PO number, then save. Style, colour, factory, currency, ports and commission come along; payments, size grid and deliveries start fresh.')
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $order->exists ? __('Edit Sales Order') . ' ' . $order->oid : __('Add New Order') }}</h5></div></div>
                <a href="{{ route('admin.order.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Order List')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-5">
                        @include('admin.orders.documents.party', [
                            'name' => 'customer_id',
                            'label' => 'Customer',
                            'url' => route('admin.order.searchCustomer'),
                            'selected' => $customer
                                ? \App\Lib\DocumentSearch::customer($customer) + ['due' => round((float) $customer->receivable($customer->id), 2)]
                                : null,
                            'createUrl' => route('admin.customers.create'),
                        ])
                    </div>
                    <div class="col-lg-7">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="date">@lang('Order Date') <span class="text-danger">*</span></label>
                                <input class="form-control" type="date" id="date" name="date" required
                                    value="{{ old('date', $order->date ?: date('Y-m-d')) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="invoice_no">@lang('Invoice No')</label>
                                <input class="form-control @error('invoice_no') is-invalid @enderror" type="text" id="invoice_no"
                                    name="invoice_no" maxlength="100" value="{{ old('invoice_no', $order->invoice_no) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="reference_id">@lang('Reference')</label>
                                <select name="reference_id" id="reference_id" class="form-select document-select"
                                    data-placeholder="@lang('Select Reference')">
                                    <option value=""></option>
                                    @foreach ($references as $refer)
                                        <option value="{{ $refer->id }}" @selected((int) $referenceId === $refer->id)>{{ $refer->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="po_number">@lang('PO No')</label>
                                <input class="form-control" type="text" id="po_number" name="po_number" maxlength="100"
                                    value="{{ old('po_number', $order->po_number) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="po_date">@lang('PO Date')</label>
                                <input class="form-control" type="date" id="po_date" name="po_date"
                                    value="{{ old('po_date', $order->po_date) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.items', ['priced' => true, 'url' => route('admin.order.searchProduct')])

        <div class="row">
            <div class="col-lg-6">
                @include('admin.orders.documents.note', ['document' => $order])
            </div>
            <div class="col-lg-6">
                @include('admin.orders.documents.totals', ['document' => $order, 'defaultType' => 'Percentage'])
            </div>
        </div>

        @include('admin.orders.documents.terms', [
            'type' => 'order', 'document' => $order, 'field' => 'terms', 'heading' => 'Invoice Terms & Conditions',
        ])
        @include('admin.orders.documents.terms', [
            'type' => 'challan', 'document' => $order, 'field' => 'challan_terms', 'heading' => 'Challan Terms & Conditions',
        ])

        @include('admin.orders.documents.actions', ['back' => route('admin.order.index')])
    </form>
    </div>
@endsection

@include('admin.orders.documents.assets', [
    'items' => \App\Lib\DocumentFormData::items($order->orderdetail, old('_token') ? old('items', []) : null, 'remarks'),
])

@if ($order->isLocked())
    @push('style')
        <style>
            #documentForm[data-locked] .item-remove { display: none; }
            #documentForm[data-locked] #partySelect + .select2,
            #documentForm[data-locked] #discount_type,
            #documentForm[data-locked] #ait_type,
            #documentForm[data-locked] #vat_type { pointer-events: none; opacity: .65; }
        </style>
    @endpush

    @push('script')
        <script>
            // The server refuses any money change on a locked order; this only shows it.
            $(function () {
                var $form = $('#documentForm');
                $form.find('#date, #discount, #ait, #vat, .item-qty, .item-price').prop('readonly', true);
                $form.find('#partySelect + .select2, #discount_type, #ait_type, #vat_type').attr('tabindex', -1)
                    .find('[tabindex]').attr('tabindex', -1);
                $form.find('#productSearch').closest('.row').hide();
            });
        </script>
    @endpush
@endif
