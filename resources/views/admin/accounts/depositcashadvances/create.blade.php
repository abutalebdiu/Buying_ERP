@extends('admin.layouts.app', ['title' => 'Add New Deposit Cash Advance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Deposit Cash Advance"
                 :action="route('admin.depositcashadvance.store')"
                 :back="route('admin.depositcashadvance.index')"
                 back-label="Deposit Cash Advance List">

        <x-form-field label="Cash Advance Account" name="cash_advance_id" required>
            <select name="cash_advance_id" id="cash_advance_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($cashAdvances as $row)
                    <option value="{{ $row->id }}" @selected((string) old('cash_advance_id', null) === (string) $row->id)>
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
