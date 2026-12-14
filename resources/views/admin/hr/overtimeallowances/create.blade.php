@extends('admin.layouts.app', ['title' => 'Enter Overtime'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- Choosing the department is a separate GET, because the sheet below is
         built from it. Without one the sheet stays empty rather than listing
         every employee in the company on a payment form. --}}
    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">@lang('Choose a Department')</h5></div></div>

            <a href="{{ route('admin.overtimeallowance.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Overtime List')
            </a>
        </div>

        <div class="card-body">
            <form action="{{ route('admin.overtimeallowance.create') }}" method="GET" class="row g-2">
                <div class="col-12 col-md-5">
                    <select name="department_id" class="form-select" aria-label="{{ __('Department') }}" onchange="this.form.submit()">
                        <option value="">@lang('Select Department')</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($department_id == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-people"></i> @lang('Load Employees')
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($department_id && $employees->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            @lang('No active employee in that department.')
        </div>
    @endif

    @if ($employees->isNotEmpty())
        <form action="{{ route('admin.overtimeallowance.store') }}" method="POST">
            @csrf

            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">@lang('Overtime Sheet')</h6>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <x-form-field label="Date" name="date" width="col-12 col-md-4" required>
                            <input type="date" name="date" id="date" class="form-control"
                                   value="{{ old('date', date('Y-m-d')) }}" required>
                        </x-form-field>

                        <x-form-field label="Note" name="note" width="col-12 col-md-8">
                            <input type="text" name="note" id="note" class="form-control"
                                   value="{{ old('note') }}" placeholder="{{ __('Applies to every row') }}">
                        </x-form-field>
                    </div>

                    {{-- The settlement choice. Leaving these blank is a real
                         option, not an omission, so it is spelt out. --}}
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">@lang('How is it settled?')</h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                @lang('Choose an account to pay this overtime now — the account is debited straight away. Leave both blank and it is carried into the month\'s salary instead.')
                            </div>

                            <div class="row g-3">
                                <x-method-account-fields :required="false" />
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>@lang('SL')</th>
                                    <th>@lang('Employee ID')</th>
                                    <th>@lang('Employee')</th>
                                    <th>@lang('Designation')</th>
                                    <th style="width: 200px">@lang('Overtime Amount')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($employees as $employee)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $employee->emp_id }}</td>
                                        <td>
                                            {{ $employee->name }}
                                            <input type="hidden" name="employee_id[]" value="{{ $employee->id }}">
                                        </td>
                                        <td>{{ $employee->designation }}</td>
                                        <td>
                                            <input type="number" step="0.01" min="0" class="form-control text-end"
                                                   name="amount[]" value="{{ old('amount.' . $loop->index) }}"
                                                   placeholder="0.00">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="form-text">
                        @lang('Rows left blank or at zero are skipped — fill in only the people who worked overtime.')
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2"></i> @lang('Save Overtime')
                    </button>
                    <a href="{{ route('admin.overtimeallowance.index') }}" class="btn btn-outline-secondary">
                        @lang('Cancel')
                    </a>
                </div>
            </div>
        </form>
    @endif
    </div>
@endsection
