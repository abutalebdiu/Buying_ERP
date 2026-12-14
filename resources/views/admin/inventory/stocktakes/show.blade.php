@extends('admin.layouts.app', ['title' => 'Stock Count Details'])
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
                        <h5 class="erp-title">@lang('Stock Count Details')</h5>
                        <div class="erp-sub">#{{ $stocktake->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stocktake.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Stock Counts')</a>
                    @if (adminCan('admin.stocktake.edit') && ! $stocktake->record_locked)
                        <a href="{{ route('admin.stocktake.edit', $stocktake->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.stocktake.destroy') && ! $stocktake->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.stocktake.destroy', $stocktake->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Warehouse')</dt>
                        <dd>{{ collect([optional($stocktake->warehouse)->code, optional($stocktake->warehouse)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Counted On')</dt>
                        <dd>{{ optional($stocktake->counted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($stocktake->remarks)) !!}</dd>
                    </div>
                    @isset($stocktake->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($stocktake->status) }}">{{ $stocktake->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($stocktake->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktake, 'entryuser')) @lang('by') {{ optional($stocktake->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($stocktake->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktake, 'edituser') && $stocktake->edit_id) @lang('by') {{ optional($stocktake->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.inventory.partials.stocktake-summary', ['item' => $stocktake])
        @include('admin.partials.erp-related', [
            'title' => 'Stock Count Lines',
            'route' => 'stocktakeline',
            'rows' => $related['stocktake_lines'] ?? collect(),
            'addQuery' => ['stocktake_id' => $stocktake->id],
            'locked' => (bool) (method_exists($stocktake, 'childLocked') ? $stocktake->childLocked('stocktake_lines') : $stocktake->children_locked),
            'columns' => [
                'Product' => fn ($r) => collect([optional($r->product)->code, optional($r->product)->name])->filter()->implode(' - '),
                'Lot' => fn ($r) => $r->lot?->code,
                'Bin' => fn ($r) => $r->bin?->code,
                'System Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->system_qty, 3, 2),
                'Counted Qty' => fn ($r) => ($r->counted_qty === null ? __('Not counted') : \App\Support\Inventory::qty($r->counted_qty)),
                'Difference' => fn ($r) => \App\Lib\ErpFormat::number($r->difference, 3, 2),
            ],
        ])
    </div>
@endsection
