@extends('admin.layouts.app', ['title' => 'Stock Count Line Details'])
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
                        <h5 class="erp-title">@lang('Stock Count Line Details')</h5>
                        <div class="erp-sub">#{{ $stocktakeline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stocktakeline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Stock Count Lines')</a>
                    @if (adminCan('admin.stocktakeline.edit') && ! $stocktakeline->record_locked)
                        <a href="{{ route('admin.stocktakeline.edit', $stocktakeline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.stocktakeline.destroy') && ! $stocktakeline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.stocktakeline.destroy', $stocktakeline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Stock Count')</dt>
                        <dd>{{ optional($stocktakeline->stocktake)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Product')</dt>
                        <dd>{{ collect([optional($stocktakeline->product)->code, optional($stocktakeline->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lot')</dt>
                        <dd>{{ $stocktakeline->lot?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bin')</dt>
                        <dd>{{ $stocktakeline->bin?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Counted Qty')</dt>
                        <dd>{{ ($stocktakeline->counted_qty === null ? __('Not counted') : \App\Support\Inventory::qty($stocktakeline->counted_qty)) }}</dd>
                    </div>
                    @isset($stocktakeline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($stocktakeline->status) }}">{{ $stocktakeline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($stocktakeline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktakeline, 'entryuser')) @lang('by') {{ optional($stocktakeline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($stocktakeline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($stocktakeline, 'edituser') && $stocktakeline->edit_id) @lang('by') {{ optional($stocktakeline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
