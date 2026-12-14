@extends('admin.layouts.app', ['title' => 'Branch Details'])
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
                        <h5 class="erp-title">@lang('Branch Details')</h5>
                        <div class="erp-sub">#{{ $branch->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.branch.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Branches')</a>
                    @if (adminCan('admin.branch.edit'))
                        <a href="{{ route('admin.branch.edit', $branch->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.branch.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.branch.destroy', $branch->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $branch->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $branch->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name (Bangla)')</dt>
                        <dd>{{ $branch->name_bn }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Address')</dt>
                        <dd>{!! nl2br(e($branch->address)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Phone')</dt>
                        <dd>{{ $branch->phone }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Is Head Office')</dt>
                        <dd>{{ $branch->is_head_office ? __('Yes') : __('No') }}</dd>
                    </div>
                    @isset($branch->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($branch->status) }}">{{ $branch->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($branch->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($branch, 'entryuser')) @lang('by') {{ optional($branch->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($branch->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($branch, 'edituser') && $branch->edit_id) @lang('by') {{ optional($branch->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
