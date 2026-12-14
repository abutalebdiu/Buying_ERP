@extends('admin.layouts.app', ['title' => 'Edit Deposit'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        The old form carried four inputs the deposits table has no column for —
        currency, convert_rate, currency_amount and attachment — so they were
        typed and thrown away. They are gone.

        It also had no Date field even though `date` is a real column, which
        meant a deposit's date could never be corrected. It is here now.
    --}}
    <x-form-card title="Edit Deposit"
                 :action="route('admin.deposit.update', $deposit->id)"
                 method="PUT"
                 :back="route('admin.deposit.index')"
                 back-label="Deposit List"
                 submit="Update">

        <x-method-account-fields :method="$deposit->payment_method_id" :account="$deposit->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $deposit->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $deposit->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" id="note" class="form-control" rows="3">{{ old('note', $deposit->note) }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('TNX No'): <strong>{{ $deposit->tnx_no }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection
