@extends('admin.layouts.app', ['title' => 'HS Code Details'])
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
                        <h5 class="erp-title">@lang('HS Code Details')</h5>
                        <div class="erp-sub">#{{ $hscode->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.hscode.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('HS Codes')</a>
                    @if (adminCan('admin.hscode.edit'))
                        <a href="{{ route('admin.hscode.edit', $hscode->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.hscode.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.hscode.destroy', $hscode->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $hscode->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Description')</dt>
                        <dd>{{ $hscode->description }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('UOM')</dt>
                        <dd>{{ collect([optional($hscode->uom)->code, optional($hscode->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($hscode->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($hscode->status) }}">{{ $hscode->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($hscode->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($hscode, 'entryuser')) @lang('by') {{ optional($hscode->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($hscode->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($hscode, 'edituser') && $hscode->edit_id) @lang('by') {{ optional($hscode->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
