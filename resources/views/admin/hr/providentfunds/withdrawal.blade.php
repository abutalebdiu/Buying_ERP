@extends('admin.layouts.app', ['title' => 'Provident Fund Withdrawal'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Provident Fund Withdrawal"
                 :action="route('admin.providentfund.withdrawal.store')"
                 :back="route('admin.providentfund.statement', $employee->id)" backLabel="Statement"
                 submit="Pay Withdrawal" size="col-xl-8">

        <input type="hidden" name="employee_id" value="{{ $employee->id }}">

        <div class="col-12">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <x-stat-card label="Employee" icon="bi-person" tone="neutral"
                                 :value="$employee->name" :hint="$employee->emp_id" />
                </div>
                <div class="col-12 col-md-6">
                    <x-stat-card label="Fund Balance" icon="bi-safe" money :value="$balances['total']"
                                 :hint="'member ' . number_format($balances['employee'], 2) . ', company ' . number_format($balances['employer'], 2)" />
                </div>
            </div>
            <hr>
        </div>

        <x-form-field label="Date" name="date" required>
            <input type="date" name="date" id="date" class="form-control"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="From Member Share" name="own_amount"
                      :hint="'Up to ' . number_format($balances['employee'], 2)">
            <input type="number" step="0.01" min="0" max="{{ max(0, $balances['employee']) }}" name="own_amount"
                   class="form-control" value="{{ old('own_amount', max(0, $balances['employee'])) }}">
        </x-form-field>

        <x-form-field label="From Company Share" name="company_amount"
                      :hint="'Up to ' . number_format($balances['employer'], 2)">
            <input type="number" step="0.01" min="0" max="{{ max(0, $balances['employer']) }}" name="company_amount"
                   class="form-control" value="{{ old('company_amount', max(0, $balances['employer'])) }}">
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Note" name="note" width="col-12"
                      hint="Full settlement on leaving, or an allowed advance.">
            <textarea name="note" id="note" rows="2" class="form-control">{{ old('note') }}</textarea>
        </x-form-field>

    </x-form-card>
    </div>
@endsection
