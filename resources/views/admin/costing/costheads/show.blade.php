@extends('admin.layouts.app', ['title' => 'Cost Head Details'])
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
                        <h5 class="erp-title">@lang('Cost Head Details')</h5>
                        <div class="erp-sub">#{{ $costhead->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.costhead.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Cost Heads')</a>
                    @if (adminCan('admin.costhead.edit'))
                        <a href="{{ route('admin.costhead.edit', $costhead->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.costhead.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.costhead.destroy', $costhead->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $costhead->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $costhead->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name (Bangla)')</dt>
                        <dd>{{ $costhead->name_bn }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Group')</dt>
                        <dd>{{ ['fabric' => 'Fabric', 'trims' => 'Trims & accessories', 'cm' => 'CM (making)', 'wash' => 'Washing', 'print' => 'Print & embroidery', 'test' => 'Testing', 'freight' => 'Freight', 'commission' => 'Commission', 'other' => 'Other'][$costhead->group ?? ''] ?? $costhead->group }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sort')</dt>
                        <dd>{{ $costhead->sort }}</dd>
                    </div>
                    @isset($costhead->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($costhead->status) }}">{{ $costhead->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($costhead->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($costhead, 'entryuser')) @lang('by') {{ optional($costhead->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($costhead->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($costhead, 'edituser') && $costhead->edit_id) @lang('by') {{ optional($costhead->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
