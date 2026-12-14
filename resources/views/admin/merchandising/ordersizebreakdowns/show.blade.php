@extends('admin.layouts.app', ['title' => 'Order Size Breakdown Details'])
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
                        <h5 class="erp-title">@lang('Order Size Breakdown Details')</h5>
                        <div class="erp-sub">#{{ $ordersizebreakdown->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.ordersizebreakdown.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Order Size Breakdowns')</a>
                    @if (adminCan('admin.ordersizebreakdown.edit'))
                        <a href="{{ route('admin.ordersizebreakdown.edit', $ordersizebreakdown->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.ordersizebreakdown.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.ordersizebreakdown.destroy', $ordersizebreakdown->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ optional($ordersizebreakdown->orderDetail)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Color')</dt>
                        <dd>{{ collect([optional($ordersizebreakdown->color)->code, optional($ordersizebreakdown->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Size')</dt>
                        <dd>{{ collect([optional($ordersizebreakdown->size)->code, optional($ordersizebreakdown->size)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($ordersizebreakdown->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($ordersizebreakdown->price, 4, 2) }}</dd>
                    </div>
                    @isset($ordersizebreakdown->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($ordersizebreakdown->status) }}">{{ $ordersizebreakdown->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($ordersizebreakdown->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($ordersizebreakdown, 'entryuser')) @lang('by') {{ optional($ordersizebreakdown->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($ordersizebreakdown->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($ordersizebreakdown, 'edituser') && $ordersizebreakdown->edit_id) @lang('by') {{ optional($ordersizebreakdown->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
