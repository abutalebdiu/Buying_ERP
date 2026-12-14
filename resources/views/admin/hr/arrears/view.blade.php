@extends('admin.layouts.app', ['title' => 'Arrear Salary'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Arrear Salary')</h5></div></div>

            <a href="{{ route('admin.arrearsalary.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> @lang('Add Arrear')
            </a>
        </div>

        <div class="card-body">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i>
                @lang('An arrear is paid through the payroll month you choose below — it is added to that month\'s net salary, so no account is debited here.')
            </div>

            <x-ajax-table :url="route('admin.arrearsalary.index')" id="arrearTable" exports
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
                <div class="col">
                    <select name="month_id" class="form-select" aria-label="{{ __('Month') }}">
                        <option value="">@lang('Pay In — Any Month')</option>
                        @foreach ($months as $month)
                            <option value="{{ $month->id }}" @selected(request('month_id') == $month->id)>
                                {{ $month->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="year_id" class="form-select" aria-label="{{ __('Year') }}">
                        <option value="">@lang('Any Year')</option>
                        @foreach ($years as $year)
                            <option value="{{ $year->id }}" @selected(request('year_id') == $year->id)>
                                {{ $year->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
