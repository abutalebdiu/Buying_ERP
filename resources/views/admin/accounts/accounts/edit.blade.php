@extends('admin.layouts.app', ['title' => 'Edit Account'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- `opening_balance` is a real column that the old edit form had no field
         for, so an account's opening balance could never be corrected. --}}
    <x-form-card title="Edit Account"
                 :action="route('admin.account.update', $account->id)"
                 method="PUT"
                 :back="route('admin.account.index')"
                 back-label="Account List"
                 submit="Update">

        <x-form-field label="Payment Method" name="payment_method_id" required>
            <select name="payment_method_id" class="form-select" required>
                <option value="">@lang('Select Method')</option>
                @foreach (\App\Models\Account\PaymentMethod::get() as $method)
                    <option value="{{ $method->id }}"
                        @selected((string) old('payment_method_id', $account->payment_method_id) === (string) $method->id)>
                        {{ $method->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Title" name="title" required>
            <input class="form-control" type="text" name="title" value="{{ old('title', $account->title) }}" required>
        </x-form-field>

        <x-form-field label="Account Name" name="account_name">
            <input class="form-control" type="text" name="account_name"
                   value="{{ old('account_name', $account->account_name) }}">
        </x-form-field>

        <x-form-field label="Account Number" name="account_number">
            <input class="form-control" type="text" name="account_number"
                   value="{{ old('account_number', $account->account_number) }}">
        </x-form-field>

        <x-form-field label="Branch" name="branch">
            <input class="form-control" type="text" name="branch" value="{{ old('branch', $account->branch) }}">
        </x-form-field>

        <x-form-field label="Routing" name="routing">
            <input class="form-control" type="text" name="routing" value="{{ old('routing', $account->routing) }}">
        </x-form-field>

        <x-form-field label="Opening Balance" name="opening_balance">
            <input class="form-control" type="number" step="0.01" name="opening_balance"
                   min="0" value="{{ old('opening_balance', $account->opening_balance) }}">
        </x-form-field>

        <x-form-field label="Ledger Account" name="ledger_account_id"
                      hint="Where this account sits in the chart of accounts.">
            <select name="ledger_account_id" class="form-select">
                <option value="">@lang('Create one automatically')</option>
                @foreach (\App\Models\Account\LedgerAccount::postable()->orderBy('code')->get() as $leaf)
                    <option value="{{ $leaf->id }}" @selected((string) old('ledger_account_id', $account->ledger_account_id) === (string) $leaf->id)>
                        {{ $leaf->code }} — {{ $leaf->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Status" name="status">
            <select name="status" class="form-select">
                @foreach (['Active', 'Inactive'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $account->status) === $s)>@lang($s)</option>
                @endforeach
            </select>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
