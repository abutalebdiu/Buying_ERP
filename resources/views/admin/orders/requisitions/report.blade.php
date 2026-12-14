@extends('admin.layouts.app', ['title' => 'Sale & Return Report'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bar-chart"></i></span><div><h5 class="erp-title">@lang('Sale & Return Report')</h5></div></div>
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
    </div>
@endsection
