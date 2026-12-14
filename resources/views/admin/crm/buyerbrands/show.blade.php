@extends('admin.layouts.app', ['title' => 'Buyer Brand Details'])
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
                        <h5 class="erp-title">@lang('Buyer Brand Details')</h5>
                        <div class="erp-sub">#{{ $buyerbrand->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.buyerbrand.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Buyer Brands')</a>
                    @if (adminCan('admin.buyerbrand.edit'))
                        <a href="{{ route('admin.buyerbrand.edit', $buyerbrand->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.buyerbrand.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.buyerbrand.destroy', $buyerbrand->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($buyerbrand->buyer)->code, optional($buyerbrand->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $buyerbrand->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $buyerbrand->code }}</dd>
                    </div>
                    @isset($buyerbrand->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($buyerbrand->status) }}">{{ $buyerbrand->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($buyerbrand->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyerbrand, 'entryuser')) @lang('by') {{ optional($buyerbrand->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($buyerbrand->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyerbrand, 'edituser') && $buyerbrand->edit_id) @lang('by') {{ optional($buyerbrand->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
