@extends('admin.layouts.app', ['title' => 'Add New Order Return Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        This file used to be a copy of the SUPPLIER payment form: it asked for a
        supplier, read $suppliers and posted supplier_id. But
        order_return_payments is keyed by customer_id and order_return_id, and
        the controller pointed at a view directory that does not exist, so the
        screen returned 500 and nobody noticed the mismatch.
    --}}
    <x-form-card title="Add New Order Return Payment"
                 :action="route('admin.orderreturnpayment.store')"
                 :back="route('admin.orderreturnpayment.index')"
                 back-label="Order Return Payment List">

        <x-form-field label="Customer" name="customer_id" required>
            <select name="customer_id" class="form-select select2" required>
                <option value="">@lang('Select Customer')</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Order Return" name="order_return_id" required>
            <select name="order_return_id" class="form-select select2" required>
                <option value="">@lang('Select Return')</option>
                @foreach ($orderreturns as $return)
                    <option value="{{ $return->id }}" @selected((string) old('order_return_id') === (string) $return->id)>
                        {{ optional($return->order)->oid ?: '#' . $return->id }}
                        — {{ number_format($return->totalamount, 2) }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
