@extends('admin.layouts.app', ['title' => 'Add New Account'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Account"
                 :action="route('admin.account.store')"
                 :back="route('admin.account.index')"
                 back-label="Account List">

        <x-form-field label="Payment Method" name="payment_method_id" required>
            <select name="payment_method_id" class="form-select" required>
                <option value="">@lang('Select Method')</option>
                @foreach (\App\Models\Account\PaymentMethod::get() as $method)
                    <option value="{{ $method->id }}" @selected((string) old('payment_method_id') === (string) $method->id)>
                        {{ $method->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Title" name="title" required>
            <input class="form-control" type="text" name="title" value="{{ old('title') }}" required>
        </x-form-field>

        <x-form-field label="Account Name" name="account_name">
            <input class="form-control" type="text" name="account_name" value="{{ old('account_name') }}">
        </x-form-field>

        <x-form-field label="Account Number" name="account_number">
            <input class="form-control" type="text" name="account_number" value="{{ old('account_number') }}">
        </x-form-field>

        <x-form-field label="Branch" name="branch">
            <input class="form-control" type="text" name="branch" value="{{ old('branch') }}">
        </x-form-field>

        <x-form-field label="Routing" name="routing">
            <input class="form-control" type="text" name="routing" value="{{ old('routing') }}">
        </x-form-field>

        <x-form-field label="Opening Balance" name="opening_balance">
            <input class="form-control" type="number" step="0.01" name="opening_balance"
                   value="{{ old('opening_balance', 0) }}" min="0">
        </x-form-field>

        <x-form-field label="Ledger Account" name="ledger_account_id"
                      hint="Where this account sits in the chart of accounts.">
            <select name="ledger_account_id" class="form-select">
                <option value="">@lang('Create one automatically')</option>
                @foreach (\App\Models\Account\LedgerAccount::postable()->orderBy('code')->get() as $leaf)
                    <option value="{{ $leaf->id }}" @selected((string) old('ledger_account_id', null) === (string) $leaf->id)>
                        {{ $leaf->code }} — {{ $leaf->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Status" name="status">
            <select name="status" class="form-select">
                @foreach (['Active', 'Inactive'] as $s)
                    <option value="{{ $s }}" @selected(old('status', 'Active') === $s)>@lang($s)</option>
                @endforeach
            </select>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
