@extends('admin.layouts.app', ['title' => 'Pay Festival Bonus'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Pay Festival Bonus"
                 :action="route('admin.festivalbonuspayment.store')"
                 :back="route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $detail->festival_bonus_id])"
                 back-label="Back to sheet">

        <input type="hidden" name="festival_bonus_detail_id" value="{{ $detail->id }}">

        <x-form-field label="Employee" name="employee">
            <input type="text" class="form-control" readonly
                   value="{{ optional($detail->employee)->name }} ({{ optional($detail->employee)->emp_id }})">
        </x-form-field>

        <x-form-field label="Occasion" name="occasion">
            <input type="text" class="form-control" readonly
                   value="{{ optional($detail->festivalbonus)->name }}">
        </x-form-field>

        <x-form-field label="Entitlement" name="entitlement">
            <input type="text" class="form-control" readonly value="{{ number_format((float) $detail->amount, 2) }}">
        </x-form-field>

        <x-form-field label="Already Paid" name="paid">
            <input type="text" class="form-control" readonly value="{{ number_format($detail->paid(), 2) }}">
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required
                      hint="Cannot exceed the outstanding balance">
            <input class="form-control" type="number" step="0.01" min="0.01"
                   max="{{ $detail->due() }}" name="amount"
                   value="{{ old('amount', $detail->due()) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('Outstanding'): <strong>{{ number_format($detail->due(), 2) }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection
