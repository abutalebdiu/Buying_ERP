@extends('admin.layouts.app', ['title' => 'Edit Attendance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @push('breadcrumb-plugins')
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.attendance.index') }}" class="btn btn-sm btn-outline-primary">Attendance List
            </a>
        </div>
    @endpush

    <form action="{{ route('admin.attendance.update', $attendance->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">@lang('Edit Attendance')</h5></div></div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="employee_id">Employee</label>
                        <select id="employee_id" name="employee_id" class="form-select">
                            <option value="">Select Employee</option>
                            @foreach ($employees as $employee)
                                <option {{ $attendance->employee_id == $employee->id ? 'selected' : '' }}
                                    value="{{ $employee->id }}">{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pb-3 col-md-6">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="date">@lang('Date')</label>
                            <input id="date" type="date" class="form-control" name="date" value="{{ $attendance->date }}">
                        </div>
                    </div>
                    <div class="pb-3 col-md-6">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="in_time">@lang('In Time')</label>
                            <input id="in_time" type="time" class="form-control" name="in_time" value="{{ $attendance->in_time }}">
                        </div>
                    </div>
                    <div class="pb-3 col-md-6">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="out_time">@lang('Out Time')</label>
                            <input id="out_time" type="time" class="form-control" name="out_time" value="{{ $attendance->out_time }}">
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="status">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">Select Status</option>
                            <option {{ $attendance->status == 'Present' ? 'selected' : '' }} value="Present">Present
                            </option>
                            <option {{ $attendance->status == 'Absent' ? 'selected' : '' }} value="Absent">Absent</option>
                            <option {{ $attendance->status == 'Holiday' ? 'selected' : '' }} value="Holiday">Holiday
                            </option>
                            <option {{ $attendance->status == 'Weekend' ? 'selected' : '' }} value="Weekend">Weekend
                            </option>
                            <option {{ $attendance->status == 'Leave' ? 'selected' : '' }} value="Leave">Leave</option>
                            <option {{ $attendance->status == 'Medical_leave' ? 'selected' : '' }} value="Medical_leave">
                                Medical_leave</option>
                            <option {{ $attendance->status == 'Short_leave' ? 'selected' : '' }} value="Short_leave">
                                Short_leave</option>
                            <option {{ $attendance->status == 'Late' ? 'selected' : '' }} value="Late">Late</option>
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
