@extends('admin.layouts.app', ['title' => 'BOM Item Details'])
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
                        <h5 class="erp-title">@lang('BOM Item Details')</h5>
                        <div class="erp-sub">#{{ $bomitem->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.bomitem.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('BOM Items')</a>
                    @if (adminCan('admin.bomitem.edit'))
                        <a href="{{ route('admin.bomitem.edit', $bomitem->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.bomitem.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.bomitem.destroy', $bomitem->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('BOM')</dt>
                        <dd>{{ optional($bomitem->bom)->version }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($bomitem->product)->code, optional($bomitem->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Color')</dt>
                        <dd>{{ collect([optional($bomitem->color)->code, optional($bomitem->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Consumption')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($bomitem->consumption, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('UOM')</dt>
                        <dd>{{ collect([optional($bomitem->uom)->code, optional($bomitem->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Wastage %')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($bomitem->wastage_pct, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Placement')</dt>
                        <dd>{{ $bomitem->placement }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier')</dt>
                        <dd>{{ collect([optional($bomitem->supplier)->code, optional($bomitem->supplier)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($bomitem->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($bomitem->status) }}">{{ $bomitem->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($bomitem->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($bomitem, 'entryuser')) @lang('by') {{ optional($bomitem->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($bomitem->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($bomitem, 'edituser') && $bomitem->edit_id) @lang('by') {{ optional($bomitem->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
