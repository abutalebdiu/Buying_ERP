@extends('admin.layouts.app',['title'=>'Edit Employee Salary'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.salarygenerate.update', $salarygenerate->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">Edit Employee Salary</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.salarygenerate.index') }}"
                        class="btn btn-outline-primary btn-sm "> <i class="bi bi-list"></i>Employee Salary List</a>
                </div>
            </div>
            <div class="card-body">
                @include('admin.orders.documents.errors')
                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="employee_id">@lang('Employee') <span
                                    class="text-danger">*</span></label>
                            <select name="employee_id" id="employee_id" class="form-select" disabled>
                                <option value=""> -- Select -- </option>
                                @foreach ($employees as $item)
                                    <option {{ $salarygenerate->employee_id == $item->id ? 'selected' : '' }}
                                        value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="month_id">@lang('Month') <span
                                    class="text-danger">*</span></label>
                            <select name="month_id" id="month_id" class="form-select" disabled>
                                <option value=""> -- Select -- </option>
                                @foreach ($months as $item)
                                    <option {{ $salarygenerate->month_id == $item->id ? 'selected' : '' }}
                                        value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="year_id">@lang('Year') <span
                                    class="text-danger">*</span></label>
                            <select name="year_id" id="year_id" class="form-select" disabled>
                                <option value=""> -- Select -- </option>
                                @foreach ($years as $year)
                                    <option  {{ $salarygenerate->year_id == $year->id ? 'selected' : '' }} value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="salary_amount">@lang('Salary Amount') <span
                                    class="text-danger">*</span></label>
                            <input id="salary_amount" class="form-control js-pay" type="number" step="0.01" min="0" name="salary_amount" value="{{ old('salary_amount', $salarygenerate->salary_amount) }}"
                                required>
                        </div>
                    </div>                    
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="advance_salary_amount">@lang('Advanced') <span
                                    class="text-danger">*</span></label>
                            <input id="advance_salary_amount" class="form-control js-pay" type="number" step="0.01" min="0" name="advance_salary_amount" value="{{ old('advance_salary_amount', $salarygenerate->advance_salary_amount) }}"
                                required>
                        </div>
                    </div>                    
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="bonus_amount">@lang('Bonus Amount') <span
                                    class="text-danger">*</span></label>
                            <input id="bonus_amount" class="form-control js-pay" type="number" step="0.01" min="0" name="bonus_amount" value="{{ old('bonus_amount', $salarygenerate->bonus_amount) }}"
                                required>
                        </div>
                    </div>                    
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="loan_amount">@lang('Loan Amount') <span
                                    class="text-danger">*</span></label>
                            <input id="loan_amount" class="form-control js-pay" type="number" step="0.01" min="0" name="loan_amount" value="{{ old('loan_amount', $salarygenerate->loan_amount) }}"
                                required>
                        </div>
                    </div>                    
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="fine_amount">@lang('Deduction Amount') <span
                                    class="text-danger">*</span></label>
                            <input id="fine_amount" class="form-control js-pay" type="number" step="0.01" min="0" name="fine_amount" value="{{ old('fine_amount', $salarygenerate->fine_amount) }}"
                                required>
                        </div>
                    </div>                    
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="payable_amount">@lang('Net Payble Amount') <span
                                    class="text-danger">*</span></label>
                            <input class="form-control fw-bold" type="text" id="payable_amount" value="{{ number_format($salarygenerate->payable_amount, 2, '.', '') }}" readonly>
                            <small class="text-muted">
                                @lang('Salary + bonus + arrear + overtime − advance − loan − deduction − provident fund.')
                                @lang('Arrear') {{ number_format($salarygenerate->arrear_amount, 2) }},
                                @lang('Overtime') {{ number_format($salarygenerate->overtime_amount, 2) }},
                                @lang('PF') {{ number_format($salarygenerate->pf_amount, 2) }}.
                                @lang('Paid') {{ number_format($salarygenerate->paidAmount(), 2) }}.
                            </small>
                        </div>
                    </div>                    
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary w-100 mt-4">@lang('Submit')
                    </button>
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection

@push('script')
    <script>
        $(document).on('input', '.js-pay', function () {
            var v = function (n) { return parseFloat($('[name=' + n + ']').val()) || 0; };
            var fixed = {{ (float) $salarygenerate->arrear_amount + (float) $salarygenerate->overtime_amount - (float) $salarygenerate->pf_amount }};
            $('#payable_amount').val((v('salary_amount') + v('bonus_amount') + fixed
                - v('advance_salary_amount') - v('loan_amount') - v('fine_amount')).toFixed(2));
        });
    </script>
@endpush
