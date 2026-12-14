@extends('admin.layouts.app', ['title' => 'Edit Conveyance Allowance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.conveyanceallowance.update', $conveyanceallowance->id) }}" method="POST"
        enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">Edit Conveyance Allowance</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.conveyanceallowance.index') }}"
                        class="btn btn-outline-primary btn-sm "> <i class="bi bi-list"></i> Conveyance Allowance
                        List</a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="employee_id">@lang('Employee') <span
                                    class="text-danger">*</span></label>
                            <select name="employee_id" id="employee_id" class="form-select select2" required>
                                <option value=""> -- Select -- </option>
                                @foreach ($employees as $employee)
                                    <option {{ $conveyanceallowance->employee_id == $employee->id ? "selected" : ""  }} value="{{ $employee->id }}">{{ $employee->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-md-3">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="month_id">@lang('Month') <span
                                    class="text-danger">*</span></label>
                            <select name="month_id" id="month_id" class="form-select" required>
                                <option value=""> -- Select -- </option>
                                @foreach ($months as $month)
                                    <option  {{ $conveyanceallowance->month_id == $month->id ? "selected" : ""  }} value="{{ $month->id }}">{{ $month->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="year_id">@lang('Year') <span
                                    class="text-danger">*</span></label>
                            <select name="year_id" id="year_id" class="form-select" required>
                                <option value=""> -- Select -- </option>
                                @foreach ($years as $year)
                                    <option {{ $conveyanceallowance->year_id == $year->id ? "selected" : ""  }}  value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="amount">@lang('Amount') <span
                                    class="text-danger">*</span></label>
                            <input id="amount" class="form-control" type="text" name="amount" value="{{ $conveyanceallowance->amount }}" required>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="date">@lang('Date') <span
                                    class="text-danger">*</span></label>
                            <input id="date" class="form-control" type="date" name="date"
                                value="{{ $conveyanceallowance->date }}" required>
                        </div>
                    </div>
                    <div class="col-12 col-md-12">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="note">@lang('Note') </label>
                            <textarea name="note" id="note" class="form-control">{{ $conveyanceallowance->note }}</textarea>
                        </div>
                    </div>


                </div>

                <div class="col-12 col-md-12">
                    <input type="submit" class="btn btn-primary float-end"
                        value="@lang('Submit')">
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection

@include('components.select2')
