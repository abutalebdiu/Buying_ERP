@extends('admin.layouts.app', ['title' => 'CI Line Details'])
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
                        <h5 class="erp-title">@lang('CI Line Details')</h5>
                        <div class="erp-sub">#{{ $ciline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.ciline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('CI Lines')</a>
                    @if (adminCan('admin.ciline.edit') && ! $ciline->record_locked)
                        <a href="{{ route('admin.ciline.edit', $ciline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.ciline.destroy') && ! $ciline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.ciline.destroy', $ciline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commercial Invoice')</dt>
                        <dd>{{ $ciline->commercialInvoice?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ \App\Support\Sourcing::lineLabel($ciline->order_detail_id) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Description')</dt>
                        <dd>{{ $ciline->description }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('HS Code')</dt>
                        <dd>{{ $ciline->hsCode?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($ciline->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Unit')</dt>
                        <dd>{{ collect([optional($ciline->uom)->code, optional($ciline->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Unit Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($ciline->unit_price, 4, 2) }}</dd>
                    </div>
                    @isset($ciline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($ciline->status) }}">{{ $ciline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($ciline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($ciline, 'entryuser')) @lang('by') {{ optional($ciline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($ciline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($ciline, 'edituser') && $ciline->edit_id) @lang('by') {{ optional($ciline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
