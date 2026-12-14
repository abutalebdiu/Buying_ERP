@extends('admin.layouts.app', ['title' => 'Edit Order Return Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Order Return Payment"
                 :action="route('admin.orderreturnpayment.update', $orderreturnpayment->id)"
                 method="PUT"
                 :back="route('admin.orderreturnpayment.index')"
                 back-label="Order Return Payment List"
                 submit="Update">

        <x-form-field label="Customer" name="customer_id" required>
            <select name="customer_id" class="form-select select2" required>
                <option value="">@lang('Select Customer')</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}"
                        @selected((string) old('customer_id', $orderreturnpayment->customer_id) === (string) $customer->id)>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Order Return" name="order_return_id" required>
            <select name="order_return_id" class="form-select select2" required>
                <option value="">@lang('Select Return')</option>
                @foreach ($orderreturns as $return)
                    <option value="{{ $return->id }}"
                        @selected((string) old('order_return_id', $orderreturnpayment->order_return_id) === (string) $return->id)>
                        {{ optional($return->order)->oid ?: '#' . $return->id }}
                        — {{ number_format($return->totalamount, 2) }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$orderreturnpayment->payment_method_id"
                                 :account="$orderreturnpayment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $orderreturnpayment->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $orderreturnpayment->date) }}" required>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('TNX No'): <strong>{{ $orderreturnpayment->tnx_no }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
