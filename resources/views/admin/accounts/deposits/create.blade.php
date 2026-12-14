@extends('admin.layouts.app', ['title' => 'Add New Deposit'])

@section('panel')
    <x-form-card title="Add New Deposit"
                 :action="route('admin.deposit.store')"
                 :back="route('admin.deposit.index')"
                 back-label="Deposit List">

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            {{-- was type="text" --}}
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" id="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </x-form-field>
    </x-form-card>
@endsection
