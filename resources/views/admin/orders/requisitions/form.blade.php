@extends('admin.layouts.app', ['title' => $requisition->exists ? 'Edit Requisition' : 'Add New Requisition'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $employeeId = old('employee_id', $requisition->employee_id);
        $employee = $employeeId ? \App\Models\HR\Employee::find($employeeId) : null;
    @endphp

    <form action="{{ $requisition->exists ? route('admin.requisition.update', $requisition->id) : route('admin.requisition.store') }}"
        method="POST" id="documentForm" data-priced="0" novalidate>
        @csrf
        @if ($requisition->exists)
            @method('PUT')
        @endif

        @include('admin.orders.documents.errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ $requisition->exists ? __('Edit Requisition') . ' ' . $requisition->ruid : __('Add New Requisition') }}</h5></div></div>
                <a href="{{ route('admin.requisition.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-list"></i> @lang('Requisition List')
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-5">
                        @include('admin.orders.documents.party', [
                            'name' => 'employee_id',
                            'label' => 'Employee',
                            'url' => route('admin.requisitions.searchEmployee'),
                            'selected' => $employee ? \App\Lib\DocumentSearch::employee($employee) : null,
                        ])
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label" for="media">@lang('Reference Name')</label>
                        <input class="form-control" type="text" id="media" name="media" maxlength="255"
                            value="{{ old('media', $requisition->media) }}">
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="date" name="date" required
                            value="{{ old('date', $requisition->date ?: date('Y-m-d')) }}">
                    </div>
                </div>
            </div>
        </div>

        @include('admin.orders.documents.items', ['priced' => false, 'url' => route('admin.requisitions.searchProduct')])

        @include('admin.orders.documents.note', ['document' => $requisition])

        @include('admin.orders.documents.terms', [
            'type' => 'requisition', 'document' => $requisition, 'field' => 'terms', 'heading' => 'Terms & Conditions',
        ])

        @include('admin.orders.documents.actions', ['back' => route('admin.requisition.index')])
    </form>
    </div>
@endsection

@include('admin.orders.documents.assets', [
    'items' => \App\Lib\DocumentFormData::items($requisition->requisitiondetail, old('_token') ? old('items', []) : null),
])
