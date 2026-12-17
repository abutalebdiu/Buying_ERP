@extends('admin.layouts.app', ['title' => 'Commercial Invoice Details'])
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
                        <h5 class="erp-title">@lang('Commercial Invoice Details')</h5>
                        <div class="erp-sub">#{{ $commercialinvoice->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commercialinvoice.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Commercial Invoices')</a>
                    @if (adminCan('admin.commercialinvoice.edit') && ! $commercialinvoice->record_locked)
                        <a href="{{ route('admin.commercialinvoice.edit', $commercialinvoice->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commercialinvoice.destroy') && ! $commercialinvoice->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commercialinvoice.destroy', $commercialinvoice->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $commercialinvoice->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Export LC')</dt>
                        <dd>{{ \Illuminate\Support\Facades\DB::table('lcs')->where('id', $commercialinvoice->lc_id)->value('lc_no') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sales Contract')</dt>
                        <dd>{{ $commercialinvoice->salesContract?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Invoice Date')</dt>
                        <dd>{{ optional($commercialinvoice->ci_date)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $commercialinvoice->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commercialinvoice->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($commercialinvoice->remarks)) !!}</dd>
                    </div>
                    @isset($commercialinvoice->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commercialinvoice->status) }}">{{ $commercialinvoice->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commercialinvoice->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commercialinvoice, 'entryuser')) @lang('by') {{ optional($commercialinvoice->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commercialinvoice->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commercialinvoice, 'edituser') && $commercialinvoice->edit_id) @lang('by') {{ optional($commercialinvoice->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.commercial.partials.ci-summary', ['item' => $commercialinvoice])
        @include('admin.partials.erp-related', [
            'title' => 'CI Lines',
            'route' => 'ciline',
            'rows' => $related['ci_lines'] ?? collect(),
            'addQuery' => ['commercial_invoice_id' => $commercialinvoice->id],
            'locked' => (bool) (method_exists($commercialinvoice, 'childLocked') ? $commercialinvoice->childLocked('ci_lines') : $commercialinvoice->children_locked),
            'addable' => ! method_exists($commercialinvoice, 'childAddable') || $commercialinvoice->childAddable('ci_lines'),
            'columns' => [
                'Order Line' => fn ($r) => \App\Support\Sourcing::lineLabel($r->order_detail_id),
                'Description' => fn ($r) => $r->description,
                'HS Code' => fn ($r) => $r->hsCode?->code,
                'Qty' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'Unit Price' => fn ($r) => \App\Lib\ErpFormat::number($r->unit_price, 4, 2),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'EXP Forms',
            'route' => 'expform',
            'rows' => $related['exp_forms'] ?? collect(),
            'addQuery' => ['commercial_invoice_id' => $commercialinvoice->id],
            'locked' => (bool) (method_exists($commercialinvoice, 'childLocked') ? $commercialinvoice->childLocked('exp_forms') : $commercialinvoice->children_locked),
            'addable' => ! method_exists($commercialinvoice, 'childAddable') || $commercialinvoice->childAddable('exp_forms'),
            'columns' => [
                'EXP No.' => fn ($r) => $r->exp_no,
                'Shipment' => fn ($r) => $r->shipment?->code,
                'Issued On' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'EXP Value' => fn ($r) => \App\Lib\ErpFormat::number($r->value, 4, 2),
                'Currency' => fn ($r) => $r->currency?->code,
                'Submit to Bank By' => fn ($r) => optional($r->submit_due_on)->format('d M Y'),
                'Submitted to Bank On' => fn ($r) => ($r->submitted_on ? \Carbon\Carbon::parse($r->submitted_on)->format('d M Y') : $r->exp_state[1]),
                'Money Due By' => fn ($r) => optional($r->repatriation_due_on)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Bills for Collection',
            'route' => 'billsubmission',
            'rows' => $related['bill_submissions'] ?? collect(),
            'addQuery' => ['commercial_invoice_id' => $commercialinvoice->id],
            'locked' => (bool) (method_exists($commercialinvoice, 'childLocked') ? $commercialinvoice->childLocked('bill_submissions') : $commercialinvoice->children_locked),
            'addable' => ! method_exists($commercialinvoice, 'childAddable') || $commercialinvoice->childAddable('bill_submissions'),
            'columns' => [
                'Ref.' => fn ($r) => $r->code,
                'Payment Terms' => fn ($r) => __(\App\Support\Income::PAYMENT_MODES[$r->payment_mode ?? ''] ?? (string) $r->payment_mode),
                'Sent to Bank On' => fn ($r) => optional($r->submitted_on)->format('d M Y'),
                'Bill Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Currency' => fn ($r) => $r->currency?->code,
                'Payment Due' => fn ($r) => optional($r->due_on)->format('d M Y'),
                'Bank Bill No.' => fn ($r) => $r->bank_ref,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Export Money Received',
            'route' => 'realization',
            'rows' => $related['realizations'] ?? collect(),
            'addQuery' => ['commercial_invoice_id' => $commercialinvoice->id],
            'locked' => (bool) (method_exists($commercialinvoice, 'childLocked') ? $commercialinvoice->childLocked('realizations') : $commercialinvoice->children_locked),
            'addable' => ! method_exists($commercialinvoice, 'childAddable') || $commercialinvoice->childAddable('realizations'),
            'columns' => [
                'Ref.' => fn ($r) => $r->code,
                'Value Date' => fn ($r) => optional($r->value_on)->format('d M Y'),
                'Currency' => fn ($r) => $r->currency?->code,
                'Money Received' => fn ($r) => \App\Lib\ErpFormat::number($r->realized_amount, 4, 2),
                'Short (written off)' => fn ($r) => \App\Lib\ErpFormat::number($r->short_amount, 4, 2),
                'Bank Charges' => fn ($r) => \App\Lib\ErpFormat::number($r->bank_charges, 4, 2),
                'Rate to BDT' => fn ($r) => \App\Lib\ErpFormat::number($r->exchange_rate, 6, 2),
                'PRC No.' => fn ($r) => $r->prc_no,
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'commercialinvoice', 'record' => $commercialinvoice])
@endsection
