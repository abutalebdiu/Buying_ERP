@extends('admin.layouts.app', ['title' => 'Add New Supplier Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- Reached from a purchase, so the purchase is fixed and shown as a summary. --}}
    <x-form-card title="Add New Supplier Payment"
                 :action="route('admin.ordersupplierpayment.store')"
                 :back="route('admin.ordersupplierpayment.index')"
                 back-label="Payment List">

        <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">
        <input type="hidden" name="supplier_id" value="{{ $purchase->supplier_id }}">

        <div class="col-12">
            <table class="table table-bordered mb-2">
                <tbody>
                    <tr>
                        <th>@lang('Supplier')</th><td>{{ optional($purchase->supplier)->name }}</td>
                        <th>@lang('Address')</th><td>{{ optional($purchase->supplier)->address }}</td>
                    </tr>
                    <tr>
                        <th>@lang('Purchase ID')</th><td>{{ $purchase->pid }}</td>
                        <th>@lang('Purchase Date')</th><td>{{ $purchase->date }}</td>
                    </tr>
                    <tr>
                        <th>@lang('Total Amount')</th>
                        <td class="num">{{ number_format($purchase->totalamount, 2) }}</td>
                        <th>@lang('Return Amount')</th>
                        <td class="num">{{ number_format($figures['returned'], 2) }}</td>
                    </tr>
                    <tr>
                        <th>@lang('Paid Amount')</th>
                        <td class="num">{{ number_format($figures['paid'], 2) }}</td>
                        <th>@lang('Due Payment / Settlement')</th>
                        <td class="num">{{ number_format($figures['adjusted'], 2) }}</td>
                    </tr>
                    <tr>
                        <th>@lang('Due Amount')</th>
                        <td class="num text-danger fw-semibold">
                            {{ number_format($figures['due'], 2) }}
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <x-form-field label="Payment Date" name="date" width="col-12 col-md-4" required>
            <input type="date" class="form-control" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Payment Type" name="payment_type" width="col-12 col-md-4">
            <select name="payment_type" class="form-select" data-payment-type>
                @foreach (['Account', 'Advanced', 'Both'] as $type)
                    <option value="{{ $type }}" @selected(old('payment_type', 'Account') === $type)>@lang($type)</option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Available Balance" name="available_balance" width="col-12 col-md-4"
                      data-when-type="Advanced Both">
            <input type="text" name="available_balance" class="form-control" readonly
                   value="{{ optional($purchase->supplier)->supplieradvancebalance($purchase->supplier_id) }}">
        </x-form-field>

        <div class="col-12" data-when-type="Account Both">
            <div class="row g-3">
                <x-method-account-fields :required="false" />
            </div>
        </div>

        <x-form-field label="Amount Paid" name="amount" width="col-12 col-md-4" data-when-type="Account Both">
            <input type="number" step="0.01" min="0" class="form-control" name="amount" value="{{ old('amount') }}">
        </x-form-field>

        <x-form-field label="VAT Withheld" name="vat_deducted_amount" width="col-12 col-md-3">
            <input type="number" step="0.01" min="0" class="form-control" name="vat_deducted_amount"
                   value="{{ old('vat_deducted_amount', 0) }}">
        </x-form-field>
        <x-form-field label="VAT Challan No" name="vat_challan_no" width="col-12 col-md-3">
            <input type="text" class="form-control" name="vat_challan_no" value="{{ old('vat_challan_no') }}">
        </x-form-field>
        <x-form-field label="AIT Withheld" name="ait_deducted_amount" width="col-12 col-md-3">
            <input type="number" step="0.01" min="0" class="form-control" name="ait_deducted_amount"
                   value="{{ old('ait_deducted_amount', 0) }}">
        </x-form-field>
        <x-form-field label="AIT Challan No" name="ait_challan_no" width="col-12 col-md-3">
            <input type="text" class="form-control" name="ait_challan_no" value="{{ old('ait_challan_no') }}">
        </x-form-field>
        <x-form-field label="Other Less" name="other_less_amount" width="col-12 col-md-4">
            <input type="number" step="0.01" min="0" class="form-control" name="other_less_amount"
                   value="{{ old('other_less_amount', 0) }}">
        </x-form-field>
        <x-form-field label="Note" name="note" width="col-12 col-md-8">
            <input type="text" class="form-control" name="note" maxlength="1000" value="{{ old('note') }}">
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@push('script')
    <script>
        // Same declarative show/hide as the order payment screen.
        (function () {
            'use strict';
            var select = document.querySelector('[data-payment-type]');
            if (!select) return;

            function apply() {
                var type = select.value;
                document.querySelectorAll('[data-when-type]').forEach(function (el) {
                    el.hidden = el.getAttribute('data-when-type').split(' ').indexOf(type) === -1;
                });
            }

            select.addEventListener('change', apply);
            apply();
        })();
    </script>
@endpush
