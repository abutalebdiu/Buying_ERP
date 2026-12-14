@extends('admin.layouts.app', ['title' => 'Edit Loan Return'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Loan Return" method="PUT"
                 :action="route('admin.loanreturn.update', $return->id)"
                 :back="route('admin.loanreturn.index')" submit="Update Return" size="col-xl-9">

        <div class="col-12">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <x-stat-card label="Employee" icon="bi-person" tone="neutral"
                                 :value="optional($return->employee)->name" :hint="$return->invoice_no" />
                </div>
                <div class="col-12 col-md-4">
                    <x-stat-card label="Against Loan" icon="bi-cash-stack" tone="info"
                                 :value="optional($return->loan)->invoice_no ?: '—'"
                                 :hint="__('Total') . ' ' . number_format((float) optional($return->loan)->total_amount, 2)" />
                </div>
                <div class="col-12 col-md-4">
                    <x-stat-card label="Available" icon="bi-wallet2" money :value="$outstanding"
                                 hint="Outstanding plus this row" />
                </div>
            </div>
            <hr>
        </div>

        <x-form-field label="Date" name="date" required>
            <input type="date" name="date" id="date" class="form-control"
                   value="{{ old('date', $return->date) }}" required>
        </x-form-field>

        <x-form-field label="Amount" name="amount" required>
            <input type="number" step="0.01" min="0.01" max="{{ $outstanding }}" name="amount" id="amount"
                   class="form-control" value="{{ old('amount', $return->amount) }}" required>
        </x-form-field>

        <x-method-account-fields :method="$return->payment_method_id" :account="$return->account_id" />

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" id="note" rows="2" class="form-control">{{ old('note', $return->note) }}</textarea>
        </x-form-field>

    </x-form-card>
    </div>
@endsection
