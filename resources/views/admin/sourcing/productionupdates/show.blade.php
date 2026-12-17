@extends('admin.layouts.app', ['title' => 'Production Update Details'])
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
                        <h5 class="erp-title">@lang('Production Update Details')</h5>
                        <div class="erp-sub">#{{ $productionupdate->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.productionupdate.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Production Updates')</a>
                    @if (adminCan('admin.productionupdate.edit'))
                        <a href="{{ route('admin.productionupdate.edit', $productionupdate->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.productionupdate.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.productionupdate.destroy', $productionupdate->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $productionupdate->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($productionupdate->factory)->code, optional($productionupdate->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Report Date')</dt>
                        <dd>{{ optional($productionupdate->report_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Stage')</dt>
                        <dd>{{ ['cutting' => 'Cutting', 'sewing' => 'Sewing', 'finishing' => 'Finishing', 'packing' => 'Packing'][$productionupdate->stage ?? ''] ?? $productionupdate->stage }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Colour')</dt>
                        <dd>{{ collect([optional($productionupdate->color)->code, optional($productionupdate->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty (pcs)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($productionupdate->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Defects (pcs)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($productionupdate->defect_qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($productionupdate->remarks)) !!}</dd>
                    </div>
                    @isset($productionupdate->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($productionupdate->status) }}">{{ $productionupdate->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($productionupdate->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($productionupdate, 'entryuser')) @lang('by') {{ optional($productionupdate->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($productionupdate->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($productionupdate, 'edituser') && $productionupdate->edit_id) @lang('by') {{ optional($productionupdate->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
    @include('admin.partials.attachments', ['type' => 'productionupdate', 'record' => $productionupdate])
@endsection
