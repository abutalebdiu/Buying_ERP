@extends('admin.layouts.app', ['title' => 'Edit Employee Loan'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Employee Loan"
                 :action="route('admin.loan.update', $loan->id)"
                 method="PUT"
                 :back="route('admin.loan.index')"
                 back-label="Employee Loan List"
                 submit="Update">

        <x-form-field label="Employee" name="employee_id" required>
            <select name="employee_id" class="form-select select2" required>
                <option value="">@lang('Select Employee')</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}"
                        @selected((string) old('employee_id', $loan->employee_id) === (string) $employee->id)>
                        {{ $employee->name }}@if ($employee->emp_id) ({{ $employee->emp_id }}) @endif
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Month" name="start_month_id">
            <select name="start_month_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($months as $row)
                    <option value="{{ $row->id }}" @selected((string) old('start_month_id', $loan->start_month_id) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Year" name="year_id">
            <select name="year_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($years as $row)
                    <option value="{{ $row->id }}" @selected((string) old('year_id', $loan->year_id) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$loan->payment_method_id" :account="$loan->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $loan->amount) }}" required>
        </x-form-field>

        <x-form-field label="Interest" name="interest">
            <input class="form-control" type="number" step="0.01" min="0" name="interest"
                   value="{{ old('interest', $loan->interest) }}">
        </x-form-field>

        <x-form-field label="Total Amount" name="total_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="total_amount"
                   value="{{ old('total_amount', $loan->total_amount) }}">
        </x-form-field>

        <x-form-field label="Monthly Settlement" name="monthly_settlement">
            <input class="form-control" type="number" step="0.01" min="0" name="monthly_settlement"
                   value="{{ old('monthly_settlement', $loan->monthly_settlement) }}">
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $loan->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $loan->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
