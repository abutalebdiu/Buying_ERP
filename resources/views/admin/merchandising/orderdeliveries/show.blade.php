@extends('admin.layouts.app', ['title' => 'Order Delivery Details'])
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
                        <h5 class="erp-title">@lang('Order Delivery Details')</h5>
                        <div class="erp-sub">#{{ $orderdelivery->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.orderdelivery.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Order Deliveries')</a>
                    @if (adminCan('admin.orderdelivery.edit'))
                        <a href="{{ route('admin.orderdelivery.edit', $orderdelivery->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.orderdelivery.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.orderdelivery.destroy', $orderdelivery->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ optional($orderdelivery->order)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ optional($orderdelivery->orderDetail)->id }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Delivery No')</dt>
                        <dd>{{ $orderdelivery->delivery_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ex Factory On')</dt>
                        <dd>{{ optional($orderdelivery->ex_factory_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('ETD')</dt>
                        <dd>{{ optional($orderdelivery->etd)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($orderdelivery->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ship Mode')</dt>
                        <dd>{{ ['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier'][$orderdelivery->ship_mode ?? ''] ?? $orderdelivery->ship_mode }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Destination Port')</dt>
                        <dd>{{ collect([optional($orderdelivery->destinationPort)->code, optional($orderdelivery->destinationPort)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    @isset($orderdelivery->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($orderdelivery->status) }}">{{ $orderdelivery->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($orderdelivery->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($orderdelivery, 'entryuser')) @lang('by') {{ optional($orderdelivery->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($orderdelivery->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($orderdelivery, 'edituser') && $orderdelivery->edit_id) @lang('by') {{ optional($orderdelivery->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
