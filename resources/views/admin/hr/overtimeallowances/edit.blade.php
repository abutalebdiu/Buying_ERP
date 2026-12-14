@extends('admin.layouts.app', ['title' => 'Edit Overtime'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Over Time Allowance" method="PUT"
                 :action="route('admin.overtimeallowance.update', $overtime->id)"
                 :back="route('admin.overtimeallowance.index')" submit="Update" size="col-xl-9">

        <x-form-field label="Employee" name="employee_id" required>
            <select name="employee_id" id="employee_id" class="form-select" required>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}"
                        @selected((string) old('employee_id', $overtime->employee_id) === (string) $employee->id)>
                        {{ $employee->name }} ({{ $employee->emp_id }})
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input type="date" name="date" id="date" class="form-control"
                   value="{{ old('date', $overtime->date) }}" required>
        </x-form-field>

        <x-form-field label="Amount" name="amount" required>
            <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control"
                   value="{{ old('amount', $overtime->amount) }}" required>
        </x-form-field>

        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i>
                @lang('Clearing the account turns this back into overtime paid with the salary, and the money already debited is returned to the account. Setting one pays it now.')
            </div>
        </div>

        <x-method-account-fields :required="false"
                                 :method="$overtime->payment_method_id"
                                 :account="$overtime->account_id" />

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" id="note" rows="2" class="form-control">{{ old('note', $overtime->note) }}</textarea>
        </x-form-field>

    </x-form-card>
    </div>
@endsection
