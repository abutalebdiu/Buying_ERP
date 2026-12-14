@extends('admin.layouts.app', ['title' => 'Edit Account Transfer'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- `date` is a real column the old edit form had no field for. --}}
    <x-form-card title="Edit Account Transfer"
                 :action="route('admin.accounttransfer.update', $accounttransfer->id)"
                 method="PUT"
                 :back="route('admin.accounttransfer.index')"
                 back-label="Transfer List"
                 submit="Update">

        <div class="col-12">
            <div class="section-title">@lang('From')</div>
        </div>

        <x-method-account-fields method-name="from_payment_method_id"
                                 account-name="from_account_id"
                                 method-label="From Payment Method"
                                 account-label="From Account"
                                 :cheque="false"
                                 :method="$accounttransfer->from_payment_method_id"
                                 :account="$accounttransfer->from_account_id" />

        <div class="col-12">
            <div class="section-title">@lang('To')</div>
        </div>

        <x-method-account-fields method-label="To Payment Method"
                                 account-label="To Account"
                                 :cheque="false"
                                 :method="$accounttransfer->payment_method_id"
                                 :account="$accounttransfer->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $accounttransfer->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $accounttransfer->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $accounttransfer->note) }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('TNX No'): <strong>{{ $accounttransfer->tnx_no }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection
