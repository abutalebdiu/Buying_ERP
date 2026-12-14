@extends('admin.layouts.app', ['title' => 'Salary Increment History'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Salary Increment History')</h6>

            <a href="{{ route('admin.salaryincrement.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-graph-up-arrow"></i> @lang('New Increment')
            </a>
        </div>

        <div class="card-body">
            <x-ajax-table :url="route('admin.salaryincrement.index')" id="incrementTable" exports date-range
                          placeholder="Employee name, ID or note">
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
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
