@extends('admin.layouts.app', ['title' => 'BOM Details'])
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
                        <h5 class="erp-title">@lang('BOM Details')</h5>
                        <div class="erp-sub">#{{ $bom->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.bom.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('BOMs')</a>
                    @if (adminCan('admin.bom.edit'))
                        <a href="{{ route('admin.bom.edit', $bom->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.bom.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.bom.destroy', $bom->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($bom->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Version')</dt>
                        <dd>{{ $bom->version }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Is Active')</dt>
                        <dd>{{ $bom->is_active ? __('Yes') : __('No') }}</dd>
                    </div>
                    @isset($bom->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($bom->status) }}">{{ $bom->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($bom->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($bom, 'entryuser')) @lang('by') {{ optional($bom->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($bom->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($bom, 'edituser') && $bom->edit_id) @lang('by') {{ optional($bom->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.partials.erp-related', [
            'title' => 'BOM Items',
            'route' => 'bomitem',
            'rows' => $related['bom_items'] ?? collect(),
            'addQuery' => ['bom_id' => $bom->id],
            'columns' => [
                'Product' => fn ($r) => collect([optional($r->product)->code, optional($r->product)->name])->filter()->implode(' - '),
                'Color' => fn ($r) => collect([optional($r->color)->code, optional($r->color)->name])->filter()->implode(' - '),
                'Placement' => fn ($r) => $r->placement,
                'Consumption' => fn ($r) => \App\Lib\ErpFormat::number($r->consumption, 3, 2),
                'UOM' => fn ($r) => collect([optional($r->uom)->code, optional($r->uom)->name])->filter()->implode(' - '),
                'Wastage %' => fn ($r) => \App\Lib\ErpFormat::number($r->wastage_pct, 4, 2),
                'Supplier' => fn ($r) => collect([optional($r->supplier)->code, optional($r->supplier)->company_name])->filter()->implode(' - '),
            ],
        ])
    </div>
@endsection
