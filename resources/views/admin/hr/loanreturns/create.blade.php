@extends('admin.layouts.app', ['title' => 'Record Loan Return'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Record Loan Return" :action="route('admin.loanreturn.store')"
                 :back="route('admin.loan.index')" backLabel="Loan List"
                 submit="Record Return" size="col-xl-9">

        <input type="hidden" name="loan_id" value="{{ $loan->id }}">

        <div class="col-12">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <x-stat-card label="Employee" icon="bi-person" tone="neutral"
                                 :value="optional($loan->employee)->name"
                                 :hint="optional($loan->employee)->emp_id" />
                </div>
                <div class="col-12 col-md-4">
                    <x-stat-card label="Loan" icon="bi-cash-stack" tone="info" :value="$loan->invoice_no"
                                 :hint="__('Total') . ' ' . number_format((float) $loan->total_amount, 2)" />
                </div>
                <div class="col-12 col-md-4">
                    <x-stat-card label="Outstanding" icon="bi-exclamation-circle" tone="danger" money
                                 :value="$outstanding" hint="After salary deductions and earlier returns" />
                </div>
            </div>
            <hr>
        </div>

        <x-form-field label="Date" name="date" required>
            <input type="date" name="date" id="date" class="form-control"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Amount" name="amount" required
                      hint="Cannot exceed the outstanding balance.">
            <input type="number" step="0.01" min="0.01" max="{{ $outstanding }}" name="amount" id="amount"
                   class="form-control" value="{{ old('amount', $outstanding) }}" required>
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" id="note" rows="2" class="form-control">{{ old('note') }}</textarea>
        </x-form-field>

    </x-form-card>
    </div>
@endsection
