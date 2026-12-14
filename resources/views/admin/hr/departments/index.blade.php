@extends('admin.layouts.app', ['title' => 'Departments'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-circle"></i></span><div><h5 class="erp-title">@lang('Add Department')</h5></div></div></div>
                <div class="card-body">
                    <form action="{{ route('admin.department.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12"><label class="form-label" for="name">@lang('Name') <span class="text-danger">*</span></label>
                            <input id="name" type="text" name="name" class="form-control" required minlength="2" maxlength="100" value="{{ old('name') }}" placeholder="@lang('e.g. Sales')"></div>
                        <div class="col-6"><label class="form-label" for="position">@lang('Order')</label>
                            <input id="position" type="number" name="position" class="form-control" min="0" max="999" value="{{ old('position', $departments->max('position') + 1) }}" required></div>
                        <div class="col-6"><label class="form-label" for="status">@lang('Status')</label>
                            <select id="status" name="status" class="form-select"><option value="Active">@lang('Active')</option><option value="Inactive">@lang('Inactive')</option></select></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Add')</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h6 class="mb-0 me-auto">@lang('Departments')</h6>
                    <a href="{{ route('admin.employee.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-people"></i> @lang('Employees')</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead><tr><th class="text-end">@lang('Action')</th><th>@lang('Name')</th><th style="width:100px">@lang('Order')</th><th style="width:140px">@lang('Status')</th><th class="text-center">@lang('Employees')</th></tr></thead>
                            <tbody>
                                @forelse ($departments as $row)
                                    <tr>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <button type="submit" form="dept-{{ $row->id }}" class="dropdown-item text-success"><i class="bi bi-check-lg"></i> @lang('Save')</button>
                                                    </li>
                                                    <li>
                                                        <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                            data-question="@lang('Delete this department?')" data-action="{{ route('admin.department.destroy', $row->id) }}"><i class="bi bi-trash"></i> @lang('Delete')</button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                        <td><input form="dept-{{ $row->id }}" type="text" name="name" class="form-control form-control-sm" value="{{ $row->name }}" required minlength="2" maxlength="100" aria-label="@lang('Name')"></td>
                                        <td><input form="dept-{{ $row->id }}" type="number" name="position" class="form-control form-control-sm" value="{{ $row->position }}" min="0" max="999" required aria-label="@lang('Order')"></td>
                                        <td><select form="dept-{{ $row->id }}" name="status" class="form-select form-select-sm" aria-label="@lang('Status')">
                                            @foreach (['Active', 'Inactive'] as $status)
                                                <option value="{{ $status }}" @selected($row->status === $status)>{{ __($status) }}</option>
                                            @endforeach
                                        </select></td>
                                        <td class="text-center"><a href="{{ route('admin.employee.index', ['department_id' => $row->id]) }}" class="badge bg-primary">{{ $row->employees_count }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">@lang('No department yet')</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $departments->links() }}</div>
                    {{-- Outside the table: a form cannot wrap a table row. --}}
                    @foreach ($departments as $row)
                        <form id="dept-{{ $row->id }}" action="{{ route('admin.department.update', $row->id) }}" method="POST">@csrf @method('PUT')</form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
