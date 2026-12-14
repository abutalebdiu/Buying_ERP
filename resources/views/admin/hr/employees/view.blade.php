@extends('admin.layouts.app', ['title' => 'Employee List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">

    <div class="d-flex flex-wrap gap-2 mb-3">
        @php $picked = (string) request('department_id'); @endphp
        <a href="{{ route('admin.employee.index') }}" class="btn btn-sm {{ $picked === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
            @lang('All') <span class="badge bg-light text-dark">{{ $departments->sum('employees_count') + $unassigned }}</span>
        </a>
        @foreach ($departments as $department)
            @if ($department->status === 'Active' || $department->employees_count)
                <a href="{{ route('admin.employee.index', ['department_id' => $department->id]) }}"
                   class="btn btn-sm {{ $picked === (string) $department->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $department->name }} <span class="badge bg-light text-dark">{{ $department->employees_count }}</span>
                </a>
            @endif
        @endforeach
        @if ($unassigned)
            <a href="{{ route('admin.employee.index', ['department_id' => 'none']) }}"
               class="btn btn-sm {{ $picked === 'none' ? 'btn-primary' : 'btn-outline-warning' }}">
                @lang('No Department') <span class="badge bg-light text-dark">{{ $unassigned }}</span>
            </a>
        @endif
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Employee List')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.department.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-diagram-3"></i> @lang('Departments')</a>
        <a href="{{ route('admin.employee.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> @lang('Add New')</a>
                </div>
            </div>
            <div class="card-body">
            <x-ajax-table :url="route('admin.employee.index')" id="employeeTable" exports placeholder="ID, name, mobile or designation">
                <div class="col">
                    <select name="department_id" class="form-select" aria-label="@lang('Department')">
                        <option value="">@lang('All Departments')</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($picked === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                        <option value="none" @selected($picked === 'none')>@lang('No Department')</option>
                    </select>
                </div>
                <div class="col">
                    <select name="status" class="form-select" aria-label="@lang('Status')">
                        @foreach (['Active' => 'Active', 'Inactive' => 'Inactive', 'All' => 'All Status'] as $value => $text)
                            <option value="{{ $value }}" @selected(request('status', 'Active') === $value)>{{ __($text) }}</option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
