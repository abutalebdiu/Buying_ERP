@extends('admin.layouts.app', ['title' => 'Sample Type Details'])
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
                        <h5 class="erp-title">@lang('Sample Type Details')</h5>
                        <div class="erp-sub">#{{ $sampletype->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.sampletype.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Sample Types')</a>
                    @if (adminCan('admin.sampletype.edit'))
                        <a href="{{ route('admin.sampletype.edit', $sampletype->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.sampletype.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.sampletype.destroy', $sampletype->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $sampletype->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $sampletype->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sort')</dt>
                        <dd>{{ $sampletype->sort }}</dd>
                    </div>
                    @isset($sampletype->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($sampletype->status) }}">{{ $sampletype->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($sampletype->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($sampletype, 'entryuser')) @lang('by') {{ optional($sampletype->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($sampletype->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($sampletype, 'edituser') && $sampletype->edit_id) @lang('by') {{ optional($sampletype->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
