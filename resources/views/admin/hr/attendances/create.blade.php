@extends('admin.layouts.app', ['title' => 'Add New Attendance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.attendance.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">Add New Attendance</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.attendance.index') }}"
                        class="btn btn-sm btn-outline-primary ">Attendance List
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="employee_id">Employee</label>
                        <select id="employee_id" name="employee_id" class="form-select select2">
                            <option value="">Select Employee</option>
                            @foreach ($employees as $employee)
                                <option {{ old('employee_id') == $employee->id ? 'selected' : '' }}
                                    value="{{ $employee->id }}">{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-3 col-md-6">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="date">@lang('Date')</label>
                            <input id="date" type="date" class="form-control" name="date" value="{{ old('date')?old('date'):Date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="pb-3 col-md-6">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="in_time">@lang('In Time')</label>
                            <input id="in_time" type="time" class="form-control" name="in_time" value="{{ old('in_time') }}">
                        </div>
                    </div>
                    <div class="pb-3 col-md-6">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="out_time">@lang('Out Time')</label>
                            <input id="out_time" type="time" class="form-control" name="out_time" value="{{ old('out_time') }}">
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="status">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">Select Status</option>
                            <option {{ old('status') == 'Present' ? 'selected' : '' }} value="Present">Present</option>
                            <option {{ old('status') == 'Absent' ? 'selected' : '' }} value="Absent">Absent</option>
                            <option {{ old('status') == 'Holiday' ? 'selected' : '' }} value="Holiday">Holiday</option>
                            <option {{ old('status') == 'Weekend' ? 'selected' : '' }} value="Weekend">Weekend</option>
                            <option {{ old('status') == 'Leave' ? 'selected' : '' }} value="Leave">Leave</option>
                            <option {{ old('status') == 'Medical_leave' ? 'selected' : '' }} value="Medical_leave">
                                Medical_leave</option>
                            <option {{ old('status') == 'Short_leave' ? 'selected' : '' }} value="Short_leave">Short_leave
                            </option>
                            <option {{ old('status') == 'Late' ? 'selected' : '' }} value="Late">Late</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-12">
                        <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-info float-start">Back</a>
                        <button type="submit" class="btn btn-primary float-end">@lang('Submit')
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection
@include('components.select2')
