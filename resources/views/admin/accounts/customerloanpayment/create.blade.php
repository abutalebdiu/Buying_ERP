@extends('admin.layouts.app', ['title' => 'Add New Customer Loan Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        The old form asked for a CUSTOMER and posted `customer_id`, which
        customer_loan_payments has no column for — so store()'s mass assignment
        dropped it and `customer_loan_id` was never set. Every payment was saved
        unlinked, which is why the list's Title column was always blank.

        It asks for the loan now, and posts customer_loan_id.
    --}}
    <x-form-card title="Add New Customer Loan Payment"
                 :action="route('admin.customerloanpayment.store')"
                 :back="route('admin.customerloanpayment.index')"
                 back-label="Customer Loan Payment List">

        <x-form-field label="Customer Loan" name="customer_loan_id" required>
            <select name="customer_loan_id" class="form-select select2" required>
                <option value="">@lang('Select Loan')</option>
                @foreach ($customerloans as $loan)
                    <option value="{{ $loan->id }}" @selected((string) old('customer_loan_id') === (string) $loan->id)>
                        {{ $loan->title }}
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

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
