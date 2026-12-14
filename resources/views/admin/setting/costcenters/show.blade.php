@extends('admin.layouts.app', ['title' => 'Cost Center Details'])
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
                        <h5 class="erp-title">@lang('Cost Center Details')</h5>
                        <div class="erp-sub">#{{ $costcenter->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.costcenter.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Cost Centers')</a>
                    @if (adminCan('admin.costcenter.edit'))
                        <a href="{{ route('admin.costcenter.edit', $costcenter->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.costcenter.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.costcenter.destroy', $costcenter->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $costcenter->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $costcenter->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name (Bangla)')</dt>
                        <dd>{{ $costcenter->name_bn }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Branch')</dt>
                        <dd>{{ collect([optional($costcenter->branch)->code, optional($costcenter->branch)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Parent')</dt>
                        <dd>{{ collect([optional($costcenter->parent)->code, optional($costcenter->parent)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Department')</dt>
                        <dd>{{ optional($costcenter->department)->name }}</dd>
                    </div>
                    @isset($costcenter->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($costcenter->status) }}">{{ $costcenter->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($costcenter->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($costcenter, 'entryuser')) @lang('by') {{ optional($costcenter->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($costcenter->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($costcenter, 'edituser') && $costcenter->edit_id) @lang('by') {{ optional($costcenter->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
