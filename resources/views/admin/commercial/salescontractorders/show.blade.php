@extends('admin.layouts.app', ['title' => 'Sales Contract Order Details'])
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
                        <h5 class="erp-title">@lang('Sales Contract Order Details')</h5>
                        <div class="erp-sub">#{{ $salescontractorder->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.salescontractorder.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Sales Contract Orders')</a>
                    @if (adminCan('admin.salescontractorder.edit') && ! $salescontractorder->record_locked)
                        <a href="{{ route('admin.salescontractorder.edit', $salescontractorder->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.salescontractorder.destroy') && ! $salescontractorder->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.salescontractorder.destroy', $salescontractorder->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sales Contract')</dt>
                        <dd>{{ $salescontractorder->salesContract?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $salescontractorder->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Value on Contract')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($salescontractorder->value, 4, 2) }}</dd>
                    </div>
                    @isset($salescontractorder->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($salescontractorder->status) }}">{{ $salescontractorder->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($salescontractorder->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($salescontractorder, 'entryuser')) @lang('by') {{ optional($salescontractorder->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($salescontractorder->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($salescontractorder, 'edituser') && $salescontractorder->edit_id) @lang('by') {{ optional($salescontractorder->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
