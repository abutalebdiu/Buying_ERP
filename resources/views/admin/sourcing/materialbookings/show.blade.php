@extends('admin.layouts.app', ['title' => 'Material Booking Details'])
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
                        <h5 class="erp-title">@lang('Material Booking Details')</h5>
                        <div class="erp-sub">#{{ $materialbooking->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.materialbooking.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Material Bookings')</a>
                    @if (adminCan('admin.materialbooking.edit'))
                        <a href="{{ route('admin.materialbooking.edit', $materialbooking->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.materialbooking.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.materialbooking.destroy', $materialbooking->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Booking No.')</dt>
                        <dd>{{ $materialbooking->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $materialbooking->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Supplier')</dt>
                        <dd>{{ collect([optional($materialbooking->supplier)->code, optional($materialbooking->supplier)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Material')</dt>
                        <dd>{{ collect([optional($materialbooking->product)->code, optional($materialbooking->product)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($materialbooking->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Unit')</dt>
                        <dd>{{ collect([optional($materialbooking->uom)->code, optional($materialbooking->uom)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($materialbooking->price, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $materialbooking->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($materialbooking->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('ETA')</dt>
                        <dd>{{ optional($materialbooking->eta)->format('d M Y') }}</dd>
                    </div>
                    @isset($materialbooking->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($materialbooking->status) }}">{{ $materialbooking->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($materialbooking->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($materialbooking, 'entryuser')) @lang('by') {{ optional($materialbooking->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($materialbooking->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($materialbooking, 'edituser') && $materialbooking->edit_id) @lang('by') {{ optional($materialbooking->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
