@extends('admin.layouts.app', ['title' => 'GRN Line Details'])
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
                        <h5 class="erp-title">@lang('GRN Line Details')</h5>
                        <div class="erp-sub">#{{ $grnline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.grnline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('GRN Lines')</a>
                    @if (adminCan('admin.grnline.edit') && ! $grnline->record_locked)
                        <a href="{{ route('admin.grnline.edit', $grnline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.grnline.destroy') && ! $grnline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.grnline.destroy', $grnline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('GRN')</dt>
                        <dd>{{ optional($grnline->grn)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($grnline->product)->code, optional($grnline->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Colour')</dt>
                        <dd>{{ collect([optional($grnline->color)->code, optional($grnline->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Purchase Line')</dt>
                        <dd>{{ \App\Support\Inventory::purchaseLineLabel($grnline->purchase_detail_id) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lot')</dt>
                        <dd>{{ $grnline->lot?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bin')</dt>
                        <dd>{{ $grnline->bin?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($grnline->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Unit')</dt>
                        <dd>{{ collect([optional($grnline->uom)->code, optional($grnline->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Unit Cost (BDT)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($grnline->unit_cost, 4, 2) }}</dd>
                    </div>
                    @isset($grnline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($grnline->status) }}">{{ $grnline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($grnline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($grnline, 'entryuser')) @lang('by') {{ optional($grnline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($grnline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($grnline, 'edituser') && $grnline->edit_id) @lang('by') {{ optional($grnline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
