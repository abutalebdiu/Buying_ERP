@extends('admin.layouts.app', ['title' => 'Add New Advance Salary'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Advance Salary"
                 :action="route('admin.salaryadvance.store')"
                 :back="route('admin.salaryadvance.index')"
                 back-label="Advance Salary List"
                 submit="Submit">

        <x-form-field label="Employee" name="employee_id" required>
            <select name="employee_id" class="form-select select2" required>
                <option value="">@lang('Select Employee')</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}"
                        @selected((string) old('employee_id') === (string) $employee->id)>
                        {{ $employee->name }}@if ($employee->emp_id) ({{ $employee->emp_id }}) @endif
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Month" name="month_id">
            <select name="month_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($months as $row)
                    <option value="{{ $row->id }}" @selected((string) old('month_id') === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Year" name="year_id">
            <select name="year_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($years as $row)
                    <option value="{{ $row->id }}" @selected((string) old('year_id') === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
