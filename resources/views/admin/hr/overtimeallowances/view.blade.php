@extends('admin.layouts.app', ['title' => 'Over Time Allowance'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Over Time Allowance')</h6>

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
@endsection
