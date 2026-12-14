@extends('admin.layouts.app', ['title' => 'Adjust Bonus Entitlement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Adjust Bonus Entitlement"
                 :action="route('admin.festivalbonusdetail.update', $festivalbonusdetail->id)"
                 method="PUT"
                 :back="route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $festivalbonusdetail->festival_bonus_id])"
                 back-label="Back to sheet"
                 submit="Update"
                 size="col-xl-8">

        <x-form-field label="Employee" name="employee">
            <input type="text" class="form-control" readonly
                   value="{{ optional($festivalbonusdetail->employee)->name }} ({{ optional($festivalbonusdetail->employee)->emp_id }})">
        </x-form-field>

        <x-form-field label="Occasion" name="occasion">
            <input type="text" class="form-control" readonly
                   value="{{ optional($festivalbonusdetail->festivalbonus)->name }}">
        </x-form-field>

        <x-form-field label="Salary" name="salary_amount">
            <input type="text" class="form-control" readonly
                   value="{{ number_format((float) $festivalbonusdetail->salary_amount, 2) }}">
        </x-form-field>

        <x-form-field label="Rate" name="bonus_percentage">
            <input type="text" class="form-control" readonly value="{{ $festivalbonusdetail->bonus_percentage }}%">
        </x-form-field>

        <x-form-field label="Bonus Amount" name="amount" required
                      hint="Cannot be set below what has already been paid">
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $festivalbonusdetail->amount) }}" required>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('Paid'): <strong>{{ number_format($festivalbonusdetail->paid(), 2) }}</strong> &nbsp;
                @lang('Due'): <strong>{{ number_format($festivalbonusdetail->due(), 2) }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection
