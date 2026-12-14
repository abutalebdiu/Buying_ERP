@extends('admin.layouts.app', ['title' => 'Sale & Return Report'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Sale & Return Report')</h6>
        </div>
        <div class="card-body">
            <p class="small text-muted mb-2">
                @lang('Totals per employee and product. Today and yesterday unless other dates are chosen.')
            </p>
            <x-ajax-table :url="route('admin.requisition.report')" id="requisitionReport" exports date-range :search="false">
                <div class="col">
                    <select name="employee_id" class="form-select" aria-label="@lang('Employee')">
                        <option value="">@lang('All Employees')</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) request('employee_id') === (string) $employee->id)>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>
@endsection
