@extends('admin.layouts.app', ['title' => 'Carton Details'])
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
                        <h5 class="erp-title">@lang('Carton Details')</h5>
                        <div class="erp-sub">#{{ $carton->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.carton.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Cartons')</a>
                    @if (adminCan('admin.carton.edit') && ! $carton->record_locked)
                        <a href="{{ route('admin.carton.edit', $carton->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.carton.destroy') && ! $carton->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.carton.destroy', $carton->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Packing List')</dt>
                        <dd>{{ $carton->packingList?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Carton From')</dt>
                        <dd>{{ $carton->carton_from }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Carton To')</dt>
                        <dd>{{ $carton->carton_to }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Line')</dt>
                        <dd>{{ \App\Support\Sourcing::lineLabel($carton->order_detail_id, false) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Colour')</dt>
                        <dd>{{ collect([optional($carton->color)->code, optional($carton->color)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Size Ratio')</dt>
                        <dd>{{ $carton->size_ratio_label }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Pcs / Carton')</dt>
                        <dd>{{ $carton->pcs_per_carton }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Net kg / Carton')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($carton->net_kg, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Gross kg / Carton')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($carton->gross_kg, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Carton Size (L x W x H cm)')</dt>
                        <dd>{{ $carton->dims }}</dd>
                    </div>
                    @isset($carton->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($carton->status) }}">{{ $carton->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($carton->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($carton, 'entryuser')) @lang('by') {{ optional($carton->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($carton->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($carton, 'edituser') && $carton->edit_id) @lang('by') {{ optional($carton->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
