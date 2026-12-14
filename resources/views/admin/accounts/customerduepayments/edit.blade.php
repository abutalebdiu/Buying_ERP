@extends('admin.layouts.app', ['title' => 'Edit Customer Due Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Customer Due Payment"
                 :action="route('admin.customerduepayment.update', $customerduepayment->id)"
                 method="PUT"
                 :back="route('admin.customerduepayment.index')"
                 back-label="Customer Due Payment List"
                 submit="Update">

        <x-form-field label="Customer" name="customer_id" required>
            <select name="customer_id" id="customer_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($customers as $row)
                    <option value="{{ $row->id }}" @selected((string) old('customer_id', $customerduepayment->customer_id) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$customerduepayment->payment_method_id" :account="$customerduepayment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $customerduepayment->amount) }}" required>
        </x-form-field>

        <x-form-field label="Less Amount" name="less_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="less_amount"
                   value="{{ old('less_amount', $customerduepayment->less_amount) }}">
        </x-form-field>
        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $customerduepayment->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $customerduepayment->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
