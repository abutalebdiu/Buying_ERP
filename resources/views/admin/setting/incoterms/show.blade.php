@extends('admin.layouts.app', ['title' => 'Incoterm Details'])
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
                        <h5 class="erp-title">@lang('Incoterm Details')</h5>
                        <div class="erp-sub">#{{ $incoterm->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.incoterm.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Incoterms')</a>
                    @if (adminCan('admin.incoterm.edit'))
                        <a href="{{ route('admin.incoterm.edit', $incoterm->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.incoterm.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.incoterm.destroy', $incoterm->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $incoterm->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $incoterm->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Version')</dt>
                        <dd>{{ $incoterm->version }}</dd>
                    </div>
                    @isset($incoterm->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($incoterm->status) }}">{{ $incoterm->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($incoterm->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($incoterm, 'entryuser')) @lang('by') {{ optional($incoterm->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($incoterm->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($incoterm, 'edituser') && $incoterm->edit_id) @lang('by') {{ optional($incoterm->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
