@extends('admin.layouts.app', ['title' => 'Shipment Line Details'])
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
                        <h5 class="erp-title">@lang('Shipment Line Details')</h5>
                        <div class="erp-sub">#{{ $shipmentline->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.shipmentline.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Shipment Lines')</a>
                    @if (adminCan('admin.shipmentline.edit') && ! $shipmentline->record_locked)
                        <a href="{{ route('admin.shipmentline.edit', $shipmentline->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.shipmentline.destroy') && ! $shipmentline->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.shipmentline.destroy', $shipmentline->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ optional($shipmentline->shipment)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ \App\Support\Sourcing::lineLabel($shipmentline->order_detail_id) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Delivery')</dt>
                        <dd>{{ \App\Support\Qc::deliveryLabel($shipmentline->order_delivery_id) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty (pcs)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($shipmentline->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Cartons')</dt>
                        <dd>{{ $shipmentline->cartons }}</dd>
                    </div>
                    @isset($shipmentline->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($shipmentline->status) }}">{{ $shipmentline->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($shipmentline->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($shipmentline, 'entryuser')) @lang('by') {{ optional($shipmentline->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($shipmentline->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($shipmentline, 'edituser') && $shipmentline->edit_id) @lang('by') {{ optional($shipmentline->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
