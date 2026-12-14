@extends('admin.layouts.app', ['title' => 'UOM Details'])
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
                        <h5 class="erp-title">@lang('UOM Details')</h5>
                        <div class="erp-sub">#{{ $uom->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.uom.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Units of Measure')</a>
                    @if (adminCan('admin.uom.edit'))
                        <a href="{{ route('admin.uom.edit', $uom->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.uom.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.uom.destroy', $uom->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $uom->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $uom->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Base UOM')</dt>
                        <dd>{{ collect([optional($uom->baseUom)->code, optional($uom->baseUom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factor')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($uom->factor, 6, 2) }}</dd>
                    </div>
                    @isset($uom->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($uom->status) }}">{{ $uom->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($uom->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($uom, 'entryuser')) @lang('by') {{ optional($uom->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($uom->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($uom, 'edituser') && $uom->edit_id) @lang('by') {{ optional($uom->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
