@extends('admin.layouts.app', ['title' => 'Designation Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-card-text"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Designation Details')</h5>
                        <div class="erp-sub">#{{ $designation->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.designation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Designations')</a>
                    @if (adminCan('admin.designation.edit'))
                        <a href="{{ route('admin.designation.edit', $designation->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.designation.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.designation.destroy', $designation->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $designation->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name (Bangla)')</dt>
                        <dd>{{ $designation->name_bn }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Grade')</dt>
                        <dd>{{ $designation->grade }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Department')</dt>
                        <dd>{{ optional($designation->department)->name }}</dd>
                    </div>
                    @isset($designation->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($designation->status) }}">{{ $designation->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($designation->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($designation, 'entryuser')) @lang('by') {{ optional($designation->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($designation->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($designation, 'edituser') && $designation->edit_id) @lang('by') {{ optional($designation->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
