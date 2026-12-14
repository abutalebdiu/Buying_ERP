@extends('admin.layouts.app', ['title' => 'Edit Bonus Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Bonus Payment"
                 :action="route('admin.festivalbonuspayment.update', $payment->id)"
                 method="PUT"
                 :back="route('admin.festivalbonuspayment.index')"
                 back-label="Payment List"
                 submit="Update">

        <x-form-field label="Employee" name="employee">
            <input type="text" class="form-control" readonly
                   value="{{ optional($payment->employee)->name }} ({{ optional($payment->employee)->emp_id }})">
        </x-form-field>

        <x-form-field label="Occasion" name="occasion">
            <input type="text" class="form-control" readonly
                   value="{{ optional(optional($payment->detail)->festivalbonus)->name }}">
        </x-form-field>

        <x-method-account-fields :method="$payment->payment_method_id" :account="$payment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0.01" name="amount"
                   value="{{ old('amount', $payment->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $payment->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="2">{{ old('note', $payment->note) }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">@lang('TNX No'): <strong>{{ $payment->tnx_no }}</strong></span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection
