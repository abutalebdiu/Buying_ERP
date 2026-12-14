@extends('admin.layouts.app', ['title' => 'Cost Sheet Item Details'])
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
                        <h5 class="erp-title">@lang('Cost Sheet Item Details')</h5>
                        <div class="erp-sub">#{{ $costsheetitem->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.costsheetitem.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Cost Sheet Items')</a>
                    @if (adminCan('admin.costsheetitem.edit'))
                        <a href="{{ route('admin.costsheetitem.edit', $costsheetitem->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.costsheetitem.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.costsheetitem.destroy', $costsheetitem->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cost Sheet')</dt>
                        <dd>{{ optional($costsheetitem->costSheet)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cost Head')</dt>
                        <dd>{{ collect([optional($costsheetitem->costHead)->code, optional($costsheetitem->costHead)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($costsheetitem->product)->code, optional($costsheetitem->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Consumption')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheetitem->consumption, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Unit Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheetitem->unit_price, 4, 2) }}</dd>
                    </div>
                    @isset($costsheetitem->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($costsheetitem->status) }}">{{ $costsheetitem->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($costsheetitem->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($costsheetitem, 'entryuser')) @lang('by') {{ optional($costsheetitem->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($costsheetitem->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($costsheetitem, 'edituser') && $costsheetitem->edit_id) @lang('by') {{ optional($costsheetitem->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
