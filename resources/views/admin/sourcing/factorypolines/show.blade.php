@extends('admin.layouts.app', ['title' => 'Factory PO Line Details'])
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
                        <h5 class="erp-title">@lang('Factory PO Line Details')</h5>
                        <div class="erp-sub">#{{ $factorypoline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.factorypoline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Factory PO Lines')</a>
                    @if (adminCan('admin.factorypoline.edit'))
                        <a href="{{ route('admin.factorypoline.edit', $factorypoline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.factorypoline.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.factorypoline.destroy', $factorypoline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory PO')</dt>
                        <dd>{{ optional($factorypoline->factoryPo)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ \App\Support\Sourcing::lineLabel($factorypoline->order_detail_id, false) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factorypoline->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Price / pc')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($factorypoline->price, 4, 2) }}</dd>
                    </div>
                    @isset($factorypoline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($factorypoline->status) }}">{{ $factorypoline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($factorypoline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($factorypoline, 'entryuser')) @lang('by') {{ optional($factorypoline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($factorypoline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($factorypoline, 'edituser') && $factorypoline->edit_id) @lang('by') {{ optional($factorypoline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
