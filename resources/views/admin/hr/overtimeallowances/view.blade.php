@extends('admin.layouts.app', ['title' => 'Over Time Allowance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Over Time Allowance')</h5></div></div>

            <a href="{{ route('admin.overtimeallowance.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> @lang('Enter Overtime')
            </a>
        </div>

        <div class="card-body">
            <x-ajax-table :url="route('admin.overtimeallowance.index')" id="overtimeTable" exports date-range
                          placeholder="Invoice, employee or note">
                <div class="col">
                    <select name="department_id" class="form-select" aria-label="{{ __('Department') }}">
                        <option value="">@lang('All Departments')</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="employee_id" class="form-select" aria-label="{{ __('Employee') }}">
                        <option value="">@lang('All Employees')</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>
                                {{ $employee->name }} ({{ $employee->emp_id }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="settlement" class="form-select" aria-label="{{ __('Settlement') }}">
                        <option value="">@lang('Any Settlement')</option>
                        <option value="paid" @selected(request('settlement') === 'paid')>@lang('Paid from account')</option>
                        <option value="salary" @selected(request('settlement') === 'salary')>@lang('With salary')</option>
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
