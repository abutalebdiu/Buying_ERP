@extends('admin.layouts.app', ['title' => 'Commission Invoice Details'])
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
                        <h5 class="erp-title">@lang('Commission Invoice Details')</h5>
                        <div class="erp-sub">#{{ $commissioninvoice->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commissioninvoice.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Commission Invoices')</a>
                    @if (adminCan('admin.commissioninvoice.edit') && ! $commissioninvoice->record_locked)
                        <a href="{{ route('admin.commissioninvoice.edit', $commissioninvoice->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commissioninvoice.destroy') && ! $commissioninvoice->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commissioninvoice.destroy', $commissioninvoice->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill To (Payer)')</dt>
                        <dd>{{ collect([optional($commissioninvoice->payer)->code, optional($commissioninvoice->payer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $commissioninvoice->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $commissioninvoice->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Invoice Date')</dt>
                        <dd>{{ optional($commissioninvoice->invoice_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Due Date')</dt>
                        <dd>{{ collect([$commissioninvoice->due_on ? \Carbon\Carbon::parse($commissioninvoice->due_on)->format('d M Y') : null, $commissioninvoice->income_state[1]])->filter()->implode(' · ') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($commissioninvoice->remarks)) !!}</dd>
                    </div>
                    @isset($commissioninvoice->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commissioninvoice->status) }}">{{ $commissioninvoice->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commissioninvoice->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissioninvoice, 'entryuser')) @lang('by') {{ optional($commissioninvoice->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commissioninvoice->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissioninvoice, 'edituser') && $commissioninvoice->edit_id) @lang('by') {{ optional($commissioninvoice->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.realization.partials.invoice-summary', ['item' => $commissioninvoice])
        @include('admin.partials.erp-related', [
            'title' => 'Invoices Paid',
            'route' => 'commissionreceiptallocation',
            'rows' => $related['commission_receipt_allocations'] ?? collect(),
            'addQuery' => ['commission_invoice_id' => $commissioninvoice->id],
            'locked' => (bool) (method_exists($commissioninvoice, 'childLocked') ? $commissioninvoice->childLocked('commission_receipt_allocations') : $commissioninvoice->children_locked),
            'addable' => ! method_exists($commissioninvoice, 'childAddable') || $commissioninvoice->childAddable('commission_receipt_allocations'),
            'columns' => [
                'Money Received' => fn ($r) => $r->commissionReceipt?->code,
                'Amount Set Against' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Credit & Debit Notes',
            'route' => 'creditdebitnote',
            'rows' => $related['credit_debit_notes'] ?? collect(),
            'addQuery' => ['commission_invoice_id' => $commissioninvoice->id],
            'locked' => (bool) (method_exists($commissioninvoice, 'childLocked') ? $commissioninvoice->childLocked('credit_debit_notes') : $commissioninvoice->children_locked),
            'addable' => ! method_exists($commissioninvoice, 'childAddable') || $commissioninvoice->childAddable('credit_debit_notes'),
            'columns' => [
                'Note No.' => fn ($r) => $r->code,
                'Note' => fn ($r) => __(\App\Support\Income::NOTE_TYPES[$r->note_type ?? ''] ?? (string) $r->note_type),
                'To Party' => fn ($r) => collect([optional($r->party)->code, optional($r->party)->company_name])->filter()->implode(' - '),
                'Issue Date' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Against' => fn ($r) => $r->reference_label,
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
@endsection
