@extends('admin.layouts.app', ['title' => 'Commission Received Details'])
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
                        <h5 class="erp-title">@lang('Commission Received Details')</h5>
                        <div class="erp-sub">#{{ $commissionreceipt->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.commissionreceipt.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Commission Received')</a>
                    @if (adminCan('admin.commissionreceipt.edit') && ! $commissionreceipt->record_locked)
                        <a href="{{ route('admin.commissionreceipt.edit', $commissionreceipt->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.commissionreceipt.destroy') && ! $commissionreceipt->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.commissionreceipt.destroy', $commissionreceipt->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Received From')</dt>
                        <dd>{{ collect([optional($commissionreceipt->payer)->code, optional($commissionreceipt->payer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Into Bank Account')</dt>
                        <dd>{{ optional($commissionreceipt->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Received On')</dt>
                        <dd>{{ optional($commissionreceipt->received_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $commissionreceipt->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionreceipt->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount Received')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionreceipt->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Charges')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($commissionreceipt->bank_charges, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Ref. / Swift No.')</dt>
                        <dd>{{ $commissionreceipt->bank_ref }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($commissionreceipt->remarks)) !!}</dd>
                    </div>
                    @isset($commissionreceipt->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($commissionreceipt->status) }}">{{ $commissionreceipt->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($commissionreceipt->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionreceipt, 'entryuser')) @lang('by') {{ optional($commissionreceipt->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($commissionreceipt->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($commissionreceipt, 'edituser') && $commissionreceipt->edit_id) @lang('by') {{ optional($commissionreceipt->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.realization.partials.receipt-summary', ['item' => $commissionreceipt])
        @include('admin.partials.erp-related', [
            'title' => 'Invoices Paid',
            'route' => 'commissionreceiptallocation',
            'rows' => $related['commission_receipt_allocations'] ?? collect(),
            'addQuery' => ['commission_receipt_id' => $commissionreceipt->id],
            'locked' => (bool) (method_exists($commissionreceipt, 'childLocked') ? $commissionreceipt->childLocked('commission_receipt_allocations') : $commissionreceipt->children_locked),
            'addable' => ! method_exists($commissionreceipt, 'childAddable') || $commissionreceipt->childAddable('commission_receipt_allocations'),
            'columns' => [
                'Commission Invoice' => fn ($r) => $r->commissionInvoice?->code,
                'Amount Set Against' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
            ],
        ])
    </div>
@endsection
