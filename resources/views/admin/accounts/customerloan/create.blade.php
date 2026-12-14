@extends('admin.layouts.app', ['title' => 'Add New Customer Loan'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- The old form had an `attachment` input, but neither loan table has
         such a column, so whatever was chosen was discarded. --}}
    <x-form-card title="Add New Customer Loan"
                 :action="route('admin.customerloan.store')"
                 :back="route('admin.customerloan.index')"
                 back-label="Customer Loan List"
                 submit="Submit">

        <x-form-field label="Title" name="title" required>
            <input class="form-control" type="text" name="title"
                   value="{{ old('title') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Start Month" name="start_month_id">
            <select name="start_month_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($months as $row)
                    <option value="{{ $row->id }}"
                        @selected((string) old('start_month_id') === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Year" name="year_id">
            <select name="year_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($years as $row)
                    <option value="{{ $row->id }}"
                        @selected((string) old('year_id') === (string) $row->id)>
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

        <x-form-field label="Interest" name="interest">
            <input class="form-control" type="number" step="0.01" min="0" name="interest"
                   value="{{ old('interest') }}">
        </x-form-field>

        <x-form-field label="Total Amount" name="total_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="total_amount"
                   value="{{ old('total_amount') }}">
        </x-form-field>

        <x-form-field label="Monthly Settlement" name="monthly_settlement">
            <input class="form-control" type="number" step="0.01" min="0" name="monthly_settlement"
                   value="{{ old('monthly_settlement') }}">
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
