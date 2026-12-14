@extends('admin.layouts.app', ['title' => 'Stock Transfer Details'])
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
                        <h5 class="erp-title">@lang('Stock Transfer Details')</h5>
                        <div class="erp-sub">#{{ $stocktransfer->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stocktransfer.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Stock Transfers')</a>
                    @if (adminCan('admin.stocktransfer.edit') && ! $stocktransfer->record_locked)
                        <a href="{{ route('admin.stocktransfer.edit', $stocktransfer->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.stocktransfer.destroy') && ! $stocktransfer->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.stocktransfer.destroy', $stocktransfer->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('From Warehouse')</dt>
                        <dd>{{ collect([optional($stocktransfer->fromWarehouse)->code, optional($stocktransfer->fromWarehouse)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('To Warehouse')</dt>
                        <dd>{{ collect([optional($stocktransfer->toWarehouse)->code, optional($stocktransfer->toWarehouse)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Transfer Date')</dt>
                        <dd>{{ optional($stocktransfer->transfer_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($stocktransfer->remarks)) !!}</dd>
                    </div>
                    @isset($stocktransfer->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($stocktransfer->status) }}">{{ $stocktransfer->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($stocktransfer->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktransfer, 'entryuser')) @lang('by') {{ optional($stocktransfer->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($stocktransfer->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktransfer, 'edituser') && $stocktransfer->edit_id) @lang('by') {{ optional($stocktransfer->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.inventory.partials.transfer-summary', ['item' => $stocktransfer])
        @include('admin.partials.erp-related', [
            'title' => 'Stock Transfer Lines',
            'route' => 'stocktransferline',
            'rows' => $related['stock_transfer_lines'] ?? collect(),
            'addQuery' => ['stock_transfer_id' => $stocktransfer->id],
            'locked' => (bool) (method_exists($stocktransfer, 'childLocked') ? $stocktransfer->childLocked('stock_transfer_lines') : $stocktransfer->children_locked),
            'columns' => [
                'Product' => fn ($r) => collect([optional($r->product)->code, optional($r->product)->name])->filter()->implode(' - '),
                'Lot' => fn ($r) => $r->lot?->code,
                'From Bin' => fn ($r) => $r->bin?->code,
                'To Bin' => fn ($r) => $r->toBin?->code,
                'Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
            ],
        ])
    </div>
@endsection
