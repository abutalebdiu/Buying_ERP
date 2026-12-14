@extends('admin.layouts.app', ['title' => 'Edit Deposit Cash Advance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Deposit Cash Advance"
                 :action="route('admin.depositcashadvance.update', $depositcashadvance->id)"
                 method="PUT"
                 :back="route('admin.depositcashadvance.index')"
                 back-label="Deposit Cash Advance List"
                 submit="Update">

        <x-form-field label="Cash Advance Account" name="cash_advance_id" required>
            <select name="cash_advance_id" id="cash_advance_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($cashAdvances as $row)
                    <option value="{{ $row->id }}" @selected((string) old('cash_advance_id', $depositcashadvance->cash_advance_id) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$depositcashadvance->payment_method_id" :account="$depositcashadvance->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $depositcashadvance->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $depositcashadvance->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $depositcashadvance->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
