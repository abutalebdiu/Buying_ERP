@extends('admin.layouts.app', ['title' => 'Packing List Details'])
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
                        <h5 class="erp-title">@lang('Packing List Details')</h5>
                        <div class="erp-sub">#{{ $packinglist->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.packinglist.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Packing Lists')</a>
                    @if (adminCan('admin.packinglist.edit') && ! $packinglist->record_locked)
                        <a href="{{ route('admin.packinglist.edit', $packinglist->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.packinglist.destroy') && ! $packinglist->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.packinglist.destroy', $packinglist->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $packinglist->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commercial Invoice')</dt>
                        <dd>{{ $packinglist->commercialInvoice?->code }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($packinglist->remarks)) !!}</dd>
                    </div>
                    @isset($packinglist->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($packinglist->status) }}">{{ $packinglist->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($packinglist->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($packinglist, 'entryuser')) @lang('by') {{ optional($packinglist->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($packinglist->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($packinglist, 'edituser') && $packinglist->edit_id) @lang('by') {{ optional($packinglist->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.commercial.partials.pl-summary', ['item' => $packinglist])
        @include('admin.partials.erp-related', [
            'title' => 'Cartons',
            'route' => 'carton',
            'rows' => $related['cartons'] ?? collect(),
            'addQuery' => ['packing_list_id' => $packinglist->id],
            'locked' => (bool) (method_exists($packinglist, 'childLocked') ? $packinglist->childLocked('cartons') : $packinglist->children_locked),
            'columns' => [
                'Carton From' => fn ($r) => $r->carton_from,
                'Carton To' => fn ($r) => $r->carton_to,
                'Order Line' => fn ($r) => \App\Support\Sourcing::lineLabel($r->order_detail_id, false),
                'Colour' => fn ($r) => collect([optional($r->color)->code, optional($r->color)->name])->filter()->implode(' - '),
                'Size Ratio' => fn ($r) => $r->size_ratio_label,
                'Pcs / Carton' => fn ($r) => $r->pcs_per_carton,
                'Net kg / Carton' => fn ($r) => \App\Lib\ErpFormat::number($r->net_kg, 3, 2),
                'Gross kg / Carton' => fn ($r) => \App\Lib\ErpFormat::number($r->gross_kg, 3, 2),
                'Carton Size (L x W x H cm)' => fn ($r) => $r->dims,
            ],
        ])
    </div>
@endsection
