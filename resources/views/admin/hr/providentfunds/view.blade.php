@extends('admin.layouts.app', ['title' => 'Provident Fund Ledger'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Provident Fund Ledger')</h6>

            <a href="{{ route('admin.providentfund.members') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-people"></i> @lang('Members')
            </a>
            <a href="{{ route('admin.providentfund.setting') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-sliders"></i> @lang('Rules')
            </a>
        </div>

        <div class="card-body">
            <x-ajax-table :url="route('admin.providentfund.index')" id="pfLedgerTable" exports date-range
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
                    <select name="type" class="form-select" aria-label="{{ __('Type') }}">
                        <option value="">@lang('All Types')</option>
                        @foreach (['opening' => 'Opening Balance', 'employee' => 'Employee Share',
                                   'employer' => 'Company Share', 'profit' => 'Profit',
                                   'withdrawal' => 'Withdrawal'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>@lang($label)</option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
