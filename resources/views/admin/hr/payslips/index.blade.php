@extends('admin.layouts.app', ['title' => 'Payslip'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card col-xl-9">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Print Payslips')</h5></div></div>

            <a href="{{ route('admin.salarygenerate.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Generated Salary')
            </a>
        </div>

        {{-- A GET first, to say how many slips a selection will produce; the
             POST below prints them. Otherwise an empty period produces a blank
             PDF and looks like a broken feature. --}}
        <form action="{{ route('admin.payslip.index') }}" method="GET">
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    @lang('Payslips are printed from generated salary — a month with no salary generated has nothing to print.')
                </div>

                <div class="row g-3">
                    <x-form-field label="Month" name="month_id" width="col-12 col-md-3" required>
                        <select name="month_id" id="month_id" class="form-select" required>
                            <option value="">@lang('Select Month')</option>
                            @foreach ($months as $month)
                                <option value="{{ $month->id }}" @selected(request('month_id') == $month->id)>
                                    {{ $month->name }}
                                </option>
                            @endforeach
                        </select>
                    </x-form-field>

                    <x-form-field label="Year" name="year_id" width="col-12 col-md-3" required>
                        <select name="year_id" id="year_id" class="form-select" required>
                            <option value="">@lang('Select Year')</option>
                            @foreach ($years as $year)
                                <option value="{{ $year->id }}" @selected(request('year_id') == $year->id)>
                                    {{ $year->name }}
                                </option>
                            @endforeach
                        </select>
                    </x-form-field>

                    <x-form-field label="Department" name="department_id" width="col-12 col-md-3"
                                  hint="Leave blank for everyone.">
                        <select name="department_id" id="department_id" class="form-select">
                            <option value="">@lang('All Departments')</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </x-form-field>

                    <x-form-field label="Employee" name="employee_id" width="col-12 col-md-3"
                                  hint="Overrides the department.">
                        <select name="employee_id" id="employee_id" class="form-select">
                            <option value="">@lang('All Employees')</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>
                                    {{ $employee->name }} ({{ $employee->emp_id }})
                                </option>
                            @endforeach
                        </select>
                    </x-form-field>
                </div>

                @if (! is_null($preview))
                    <div class="alert {{ $preview ? 'alert-success' : 'alert-warning' }} mt-3 mb-0">
                        <i class="bi bi-{{ $preview ? 'check-circle' : 'exclamation-triangle' }}"></i>
                        @if ($preview)
                            {{ trans_choice(':count payslip is ready to print.|:count payslips are ready to print.', $preview, ['count' => $preview]) }}
                        @else
                            @lang('No generated salary matches that selection.')
                        @endif
                    </div>
                @endif
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-search"></i> @lang('Check')
                </button>

                {{-- Sends the same fields to the print route, which streams the
                     PDF. Read-only, so it stays a GET like the form. --}}
                <button type="submit" class="btn btn-primary" formtarget="_blank"
                        formaction="{{ route('admin.payslip.print') }}"
                        @disabled($preview === 0)>
                    <i class="bi bi-printer"></i> @lang('Print Payslips')
                </button>
            </div>
        </form>
    </div>
    </div>
@endsection
