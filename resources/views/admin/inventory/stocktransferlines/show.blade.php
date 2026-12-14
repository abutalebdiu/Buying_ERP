@extends('admin.layouts.app', ['title' => 'Stock Transfer Line Details'])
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
                        <h5 class="erp-title">@lang('Stock Transfer Line Details')</h5>
                        <div class="erp-sub">#{{ $stocktransferline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stocktransferline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Stock Transfer Lines')</a>
                    @if (adminCan('admin.stocktransferline.edit') && ! $stocktransferline->record_locked)
                        <a href="{{ route('admin.stocktransferline.edit', $stocktransferline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.stocktransferline.destroy') && ! $stocktransferline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.stocktransferline.destroy', $stocktransferline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Transfer')</dt>
                        <dd>{{ optional($stocktransferline->stockTransfer)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($stocktransferline->product)->code, optional($stocktransferline->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lot')</dt>
                        <dd>{{ $stocktransferline->lot?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('From Bin')</dt>
                        <dd>{{ $stocktransferline->bin?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('To Bin')</dt>
                        <dd>{{ $stocktransferline->toBin?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($stocktransferline->qty, 3, 2) }}</dd>
                    </div>
                    @isset($stocktransferline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($stocktransferline->status) }}">{{ $stocktransferline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($stocktransferline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktransferline, 'entryuser')) @lang('by') {{ optional($stocktransferline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($stocktransferline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktransferline, 'edituser') && $stocktransferline->edit_id) @lang('by') {{ optional($stocktransferline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
