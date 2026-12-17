@extends('admin.layouts.app', ['title' => 'LC Details'])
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
                        <h5 class="erp-title">@lang('LC Details')</h5>
                        <div class="erp-sub">#{{ $lc->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.lc.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Export LCs')</a>
                    @if (adminCan('admin.lc.edit') && ! $lc->record_locked)
                        <a href="{{ route('admin.lc.edit', $lc->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.lc.destroy') && ! $lc->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.lc.destroy', $lc->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('LC No.')</dt>
                        <dd>{{ $lc->lc_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('LC Kind')</dt>
                        <dd>{{ __(\App\Support\Lc::KINDS[$lc->kind ?? ''] ?? (string) $lc->kind) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Own LC (in our books)')</dt>
                        <dd>{{ $lc->is_own ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer (Applicant)')</dt>
                        <dd>{{ collect([optional($lc->buyer)->code, optional($lc->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Beneficiary Factory')</dt>
                        <dd>{{ collect([optional($lc->beneficiary)->code, optional($lc->beneficiary)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issuing Bank')</dt>
                        <dd>{{ $lc->issuing_bank }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Our Bank Account (Lien)')</dt>
                        <dd>{{ optional($lc->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Payment')</dt>
                        <dd>{{ __(\App\Support\Lc::TYPES[$lc->lc_type ?? ''] ?? (string) $lc->lc_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $lc->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lc->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('LC Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lc->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Freight in LC Value')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lc->freight_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Insurance in LC Value')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lc->insurance_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission in LC Value')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lc->commission_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Tolerance %')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lc->tolerance_pct, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issue Date')</dt>
                        <dd>{{ optional($lc->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expiry Date')</dt>
                        <dd>{{ optional($lc->expires_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Last Shipment Date')</dt>
                        <dd>{{ optional($lc->last_ship_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Presentation Days')</dt>
                        <dd>{{ $lc->presentation_days }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Partial Shipment Allowed')</dt>
                        <dd>{{ $lc->partial_allowed ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Transhipment Allowed')</dt>
                        <dd>{{ $lc->transship_allowed ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Payment Term')</dt>
                        <dd>{{ collect([optional($lc->paymentTerm)->code, optional($lc->paymentTerm)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Usance Days')</dt>
                        <dd>{{ $lc->usance_days }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('UD No.')</dt>
                        <dd>{{ $lc->ud_no ?: '—' }}@if ($lc->ud_date) <span class="text-muted">· {{ showDateTime($lc->ud_date, 'd M Y') }}</span>@endif @if ($lc->ud_amendment)<span class="text-muted">· @lang('Amendment') {{ $lc->ud_amendment }}</span>@endif</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($lc->remarks)) !!}</dd>
                    </div>
                    @isset($lc->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($lc->status) }}">{{ $lc->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($lc->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($lc, 'entryuser')) @lang('by') {{ optional($lc->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($lc->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($lc, 'edituser') && $lc->edit_id) @lang('by') {{ optional($lc->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.lc.partials.lc-summary', ['item' => $lc])
        @include('admin.partials.erp-related', [
            'title' => 'Orders on LC',
            'route' => 'lcorder',
            'rows' => $related['lc_orders'] ?? collect(),
            'addQuery' => ['lc_id' => $lc->id],
            'locked' => (bool) (method_exists($lc, 'childLocked') ? $lc->childLocked('lc_orders') : $lc->children_locked),
            'addable' => ! method_exists($lc, 'childAddable') || $lc->childAddable('lc_orders'),
            'columns' => [
                'Order' => fn ($r) => $r->order ? ($r->order->oid ?: __('Order #') . $r->order_id) : '',
                'Value on LC' => fn ($r) => \App\Lib\ErpFormat::number($r->value, 4, 2),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'LC Amendments',
            'route' => 'lcamendment',
            'rows' => $related['lc_amendments'] ?? collect(),
            'addQuery' => ['lc_id' => $lc->id],
            'locked' => (bool) (method_exists($lc, 'childLocked') ? $lc->childLocked('lc_amendments') : $lc->children_locked),
            'addable' => ! method_exists($lc, 'childAddable') || $lc->childAddable('lc_amendments'),
            'columns' => [
                'Amendment No.' => fn ($r) => $r->amend_no,
                'Amendment Date' => fn ($r) => optional($r->amended_on)->format('d M Y'),
                'New LC Amount' => fn ($r) => (float) $r->new_amount > 0 ? \App\Lib\ErpFormat::number($r->new_amount, 4, 2) : __('No change'),
                'New Last Shipment Date' => fn ($r) => optional($r->new_last_ship_on)->format('d M Y'),
                'New Expiry Date' => fn ($r) => optional($r->new_expires_on)->format('d M Y'),
                'Accepted On' => fn ($r) => optional($r->accepted_on)->format('d M Y'),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'BTB LCs',
            'route' => 'btblc',
            'rows' => $related['btb_lcs'] ?? collect(),
            'addQuery' => ['master_lc_id' => $lc->id],
            'locked' => (bool) (method_exists($lc, 'childLocked') ? $lc->childLocked('btb_lcs') : $lc->children_locked),
            'addable' => ! method_exists($lc, 'childAddable') || $lc->childAddable('btb_lcs'),
            'columns' => [
                'BTB LC No.' => fn ($r) => $r->btb_no,
                'Sales Contract' => fn ($r) => optional($r->salesContract)->code,
                'Supplier (Beneficiary)' => fn ($r) => collect([optional($r->supplier)->code, optional($r->supplier)->company_name])->filter()->implode(' - '),
                'Currency' => fn ($r) => $r->currency?->code,
                'BTB Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Opening Date' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'Expiry Date' => fn ($r) => optional($r->expires_on)->format('d M Y'),
                'Usance Days' => fn ($r) => $r->usance_days,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Commercial Invoices',
            'route' => 'commercialinvoice',
            'rows' => $related['commercial_invoices'] ?? collect(),
            'addQuery' => ['lc_id' => $lc->id],
            'locked' => (bool) (method_exists($lc, 'childLocked') ? $lc->childLocked('commercial_invoices') : $lc->children_locked),
            'addable' => ! method_exists($lc, 'childAddable') || $lc->childAddable('commercial_invoices'),
            'columns' => [
                'Invoice No.' => fn ($r) => $r->code,
                'Shipment' => fn ($r) => $r->shipment?->code,
                'Buyer' => fn ($r) => collect([optional($r->buyer)->code, optional($r->buyer)->company_name])->filter()->implode(' - '),
                'Invoice Date' => fn ($r) => optional($r->ci_date)->format('d M Y'),
                'Currency' => fn ($r) => $r->currency?->code,
                'Invoice Total' => fn ($r) => \App\Lib\ErpFormat::number($r->total, 4, 2),
                'Stage' => fn ($r) => $r->stage_label,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Documents to Bank',
            'route' => 'lcdocumentsubmission',
            'rows' => $related['lc_document_submissions'] ?? collect(),
            'addQuery' => ['lc_id' => $lc->id],
            'locked' => (bool) (method_exists($lc, 'childLocked') ? $lc->childLocked('lc_document_submissions') : $lc->children_locked),
            'addable' => ! method_exists($lc, 'childAddable') || $lc->childAddable('lc_document_submissions'),
            'columns' => [
                'Ref.' => fn ($r) => $r->code,
                'Commercial Invoice' => fn ($r) => $r->commercialInvoice?->code,
                'Submitted On' => fn ($r) => optional($r->submitted_on)->format('d M Y'),
                'Bank Bill No. (FDBC)' => fn ($r) => $r->bill_no,
                'Bill Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Accepted On' => fn ($r) => optional($r->accepted_on)->format('d M Y'),
                'Maturity Date' => fn ($r) => optional($r->maturity_on)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Packing Credit & EDF',
            'route' => 'exportloan',
            'rows' => $related['export_loans'] ?? collect(),
            'addQuery' => ['lc_id' => $lc->id],
            'locked' => (bool) (method_exists($lc, 'childLocked') ? $lc->childLocked('export_loans') : $lc->children_locked),
            'addable' => ! method_exists($lc, 'childAddable') || $lc->childAddable('export_loans'),
            'columns' => [
                'Loan Ref.' => fn ($r) => $r->code,
                'Bank Limit' => fn ($r) => collect([$r->bankFacility?->bank_name, strtoupper((string) $r->bankFacility?->facility_type)])->filter()->implode(' - '),
                'Sales Contract' => fn ($r) => optional($r->salesContract)->code,
                'Disbursed On' => fn ($r) => optional($r->disbursed_on)->format('d M Y'),
                'Loan Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Currency' => fn ($r) => $r->currency?->code,
                'Due On' => fn ($r) => optional($r->due_on)->format('d M Y'),
                'Adjusted from Proceeds' => fn ($r) => \App\Lib\ErpFormat::number($r->adjusted_amount, 4, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'lc', 'record' => $lc])
@endsection
