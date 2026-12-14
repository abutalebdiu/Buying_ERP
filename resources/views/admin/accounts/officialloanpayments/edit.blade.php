@extends('admin.layouts.app', ['title' => 'Edit Official Loan Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Official Loan Payment"
                 :action="route('admin.officialloanpayment.update', $officialloanpayment->id)"
                 method="PUT"
                 :back="route('admin.officialloanpayment.index')"
                 back-label="Official Loan Payment List"
                 submit="Update">

        <x-form-field label="Official Loan" name="official_loan_id" required>
            <select name="official_loan_id" class="form-select select2" required>
                <option value="">@lang('Select Loan')</option>
                @foreach ($officialloans as $loan)
                    <option value="{{ $loan->id }}"
                        @selected((string) old('official_loan_id', $officialloanpayment->official_loan_id) === (string) $loan->id)>
                        {{ $loan->title }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$officialloanpayment->payment_method_id"
                                 :account="$officialloanpayment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $officialloanpayment->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $officialloanpayment->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $officialloanpayment->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
