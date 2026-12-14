@extends('admin.layouts.app', ['title' => 'Edit Employee'])
@section('panel')
    <div class="page-breadcrumb d-flex flex-wrap gap-2 align-items-center mb-2 border-bottom pb-2">
        <h6 class="m-0 me-auto">@lang('Edit Employee') — {{ $employee->name }}</h6>
        @if ($employee->status === 'Active')
            <form action="{{ route('admin.employee.portal', $employee->id) }}" method="POST">
                @csrf
                <button class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-right"></i> @lang('Employee Dashboard')</button>
            </form>
        @endif
        <a href="{{ route('admin.employee.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-list"></i> @lang('Employee List')</a>
    </div>

    @include('admin.hr.employees.form', ['employee' => $employee])
@endsection
