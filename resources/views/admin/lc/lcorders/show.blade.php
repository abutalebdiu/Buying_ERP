@extends('admin.layouts.app', ['title' => 'Order on LC Details'])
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
                        <h5 class="erp-title">@lang('Order on LC Details')</h5>
                        <div class="erp-sub">#{{ $lcorder->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.lcorder.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Orders on LC')</a>
                    @if (adminCan('admin.lcorder.edit') && ! $lcorder->record_locked)
                        <a href="{{ route('admin.lcorder.edit', $lcorder->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.lcorder.destroy') && ! $lcorder->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.lcorder.destroy', $lcorder->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('LC')</dt>
                        <dd>{{ $lcorder->lc?->lc_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $lcorder->order ? ($lcorder->order->oid ?: __('Order #') . $lcorder->order_id) : '' }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Value on LC')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lcorder->value, 4, 2) }}</dd>
                    </div>
                    @isset($lcorder->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($lcorder->status) }}">{{ $lcorder->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($lcorder->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($lcorder, 'entryuser')) @lang('by') {{ optional($lcorder->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($lcorder->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($lcorder, 'edituser') && $lcorder->edit_id) @lang('by') {{ optional($lcorder->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
