@extends('admin.layouts.app', ['title' => 'Cost Sheet Details'])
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
                        <h5 class="erp-title">@lang('Cost Sheet Details')</h5>
                        <div class="erp-sub">#{{ $costsheet->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.costsheet.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Cost Sheets')</a>
                    @if (adminCan('admin.quotation.create'))
                        <a href="{{ route('admin.quotation.create', ['cost_sheet_id' => $costsheet->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-tags"></i> @lang('Make Price Offer')</a>
                    @endif
                    @if (adminCan('admin.costsheet.copy'))
                        <form method="POST" action="{{ route('admin.costsheet.copy', $costsheet->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Make a new cost sheet copied from this one?') }}')">
                            @csrf
                            <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-copy"></i> @lang('Copy')</button>
                        </form>
                    @endif
                    @if (adminCan('admin.costsheet.edit'))
                        <a href="{{ route('admin.costsheet.edit', $costsheet->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.costsheet.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.costsheet.destroy', $costsheet->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $costsheet->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($costsheet->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($costsheet->buyer)->code, optional($costsheet->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Business Model')</dt>
                        <dd>{{ ['commission' => 'Buying house commission', 'direct_export' => 'Direct export'][$costsheet->business_model ?? ''] ?? $costsheet->business_model }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $costsheet->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheet->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheet->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheet->factory_price, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Basis')</dt>
                        <dd>{{ ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'][$costsheet->commission_basis ?? ''] ?? $costsheet->commission_basis }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheet->commission_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer Target Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheet->target_price, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Final FOB Price')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($costsheet->final_price, 4, 2) }}</dd>
                    </div>
                    @isset($costsheet->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($costsheet->status) }}">{{ $costsheet->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($costsheet->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($costsheet, 'entryuser')) @lang('by') {{ optional($costsheet->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($costsheet->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($costsheet, 'edituser') && $costsheet->edit_id) @lang('by') {{ optional($costsheet->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.costing.partials.cost-sheet-summary', ['item' => $costsheet])
        @include('admin.partials.erp-related', [
            'title' => 'Cost Sheet Items',
            'route' => 'costsheetitem',
            'rows' => $related['cost_sheet_items'] ?? collect(),
            'addMany' => ['admin.costsheet.addlines', $costsheet->id],
            'addQuery' => ['cost_sheet_id' => $costsheet->id],
            'columns' => [
                'Cost Head' => fn ($r) => collect([optional($r->costHead)->code, optional($r->costHead)->name])->filter()->implode(' - '),
                'Product' => fn ($r) => collect([optional($r->product)->code, optional($r->product)->name])->filter()->implode(' - '),
                'Consumption' => fn ($r) => \App\Lib\ErpFormat::number($r->consumption, 3, 2),
                'Unit Price' => fn ($r) => \App\Lib\ErpFormat::number($r->unit_price, 4, 2),
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'costsheet', 'record' => $costsheet])
@endsection
