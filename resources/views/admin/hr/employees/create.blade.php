@extends('admin.layouts.app', ['title' => 'Add New Employee'])
@section('panel')
    <div class="page-breadcrumb d-flex flex-wrap gap-2 align-items-center mb-2 border-bottom pb-2">
        <h6 class="m-0 me-auto">@lang('Add New Employee')</h6>
        <a href="{{ route('admin.employee.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-list"></i> @lang('Employee List')</a>
    </div>

    @include('admin.hr.employees.form', ['employee' => null])
@endsection
