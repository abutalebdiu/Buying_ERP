@extends('admin.layouts.app', ['title' => 'Add New Customer Due Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Customer Due Payment"
                 :action="route('admin.customerduepayment.store')"
                 :back="route('admin.customerduepayment.index')"
                 back-label="Customer Due Payment List">

        <x-form-field label="Customer" name="customer_id" required>
            <select name="customer_id" id="customer_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($customers as $row)
                    <option value="{{ $row->id }}" @selected((string) old('customer_id', null) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount') }}" required>
        </x-form-field>

        <x-form-field label="Less Amount" name="less_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="less_amount"
                   value="{{ old('less_amount') }}">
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
