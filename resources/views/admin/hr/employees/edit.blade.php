@extends('admin.layouts.app', ['title' => 'Edit Employee'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 border-0">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">@lang('Edit Employee') — {{ $employee->name }}</h5></div></div>
            <div class="d-flex flex-wrap gap-2">
                @if ($employee->status === 'Active')
            <form action="{{ route('admin.employee.portal', $employee->id) }}" method="POST">
                @csrf
                <button class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-right"></i> @lang('Employee Dashboard')</button>
            </form>
        @endif
        <a href="{{ route('admin.employee.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-list"></i> @lang('Employee List')</a>
            </div>
        </div>
    </div>

    @include('admin.hr.employees.form', ['employee' => $employee])
    </div>
@endsection
