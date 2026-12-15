@extends('admin.layouts.app', ['title' => 'Sales Contract Details'])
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
                        <h5 class="erp-title">@lang('Sales Contract Details')</h5>
                        <div class="erp-sub">#{{ $salescontract->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.salescontract.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Sales Contracts')</a>
                    @if (adminCan('admin.salescontract.edit') && ! $salescontract->record_locked)
                        <a href="{{ route('admin.salescontract.edit', $salescontract->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.salescontract.destroy') && ! $salescontract->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.salescontract.destroy', $salescontract->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($salescontract->buyer)->code, optional($salescontract->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Contract Date')</dt>
                        <dd>{{ optional($salescontract->contract_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $salescontract->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($salescontract->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Contract Value')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($salescontract->value, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Tolerance (%)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($salescontract->tolerance_pct, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Payment Term')</dt>
                        <dd>{{ collect([optional($salescontract->paymentTerm)->code, optional($salescontract->paymentTerm)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expires On')</dt>
                        <dd>{{ optional($salescontract->expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('UD No.')</dt>
                        <dd>{{ $salescontract->ud_no ?: '—' }}@if ($salescontract->ud_date) <span class="text-muted">· {{ showDateTime($salescontract->ud_date, 'd M Y') }}</span>@endif @if ($salescontract->ud_amendment)<span class="text-muted">· @lang('Amendment') {{ $salescontract->ud_amendment }}</span>@endif</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($salescontract->remarks)) !!}</dd>
                    </div>
                    @isset($salescontract->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($salescontract->status) }}">{{ $salescontract->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($salescontract->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($salescontract, 'entryuser')) @lang('by') {{ optional($salescontract->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($salescontract->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($salescontract, 'edituser') && $salescontract->edit_id) @lang('by') {{ optional($salescontract->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.commercial.partials.contract-summary', ['item' => $salescontract])
        @include('admin.partials.erp-related', [
            'title' => 'Sales Contract Orders',
            'route' => 'salescontractorder',
            'rows' => $related['sales_contract_orders'] ?? collect(),
            'addQuery' => ['sales_contract_id' => $salescontract->id],
            'locked' => (bool) (method_exists($salescontract, 'childLocked') ? $salescontract->childLocked('sales_contract_orders') : $salescontract->children_locked),
            'columns' => [
                'Order' => fn ($r) => $r->order?->oid,
                'Value on Contract' => fn ($r) => \App\Lib\ErpFormat::number($r->value, 4, 2),
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'salescontract', 'record' => $salescontract])
@endsection
