@extends('admin.layouts.app', ['title' => 'Add New Account Transfer'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Account Transfer"
                 :action="route('admin.accounttransfer.store')"
                 :back="route('admin.accounttransfer.index')"
                 back-label="Transfer List">

        {{-- Two independent method → account pairs: money leaves one and lands
             in the other. Both had the broken @selected(old(...)) form. --}}
        <div class="col-12">
            <div class="section-title">@lang('From')</div>
        </div>

        <x-method-account-fields method-name="from_payment_method_id"
                                 account-name="from_account_id"
                                 method-label="From Payment Method"
                                 account-label="From Account" :cheque="false" />

        <div class="col-12">
            <div class="section-title">@lang('To')</div>
        </div>

        <x-method-account-fields method-label="To Payment Method" account-label="To Account" :cheque="false" />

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
