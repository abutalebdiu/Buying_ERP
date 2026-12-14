@extends('admin.layouts.app', ['title' => 'Employee Loan Return'])

@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Employee Loan Return')</h6>

            <a href="{{ route('admin.loan.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-cash-stack"></i> @lang('Loan List')
            </a>
        </div>

        <div class="card-body">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i>
                @lang('A return is recorded against one loan — open the loan list and press Return on the loan being repaid.')
            </div>

            <x-ajax-table :url="route('admin.loanreturn.index')" id="loanReturnTable" exports date-range
                          placeholder="Invoice, employee or note">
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
