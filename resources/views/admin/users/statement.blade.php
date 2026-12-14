@extends('admin.layouts.app', ['title' => 'Supplier Account Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.partials.statement_summary', [
        'party' => $supplier, 'sheet' => $sheet,
        'balanceLabel' => 'Total Payable', 'creditLabel' => 'Supplier Owes Us',
    ])

    <div class="card">
        <ul class="nav nav-tabs" role="tablist">
            @foreach ([
                'pane-purchases'    => 'Purchase History',
                'pane-payments'     => 'Payment History',
                'pane-duepayments'  => 'Due Payment History',
                'pane-returns'      => 'Returns & Refunds',
                'pane-transactions' => 'Transaction History',
            ] as $pane => $label)
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" id="{{ $pane }}-tab"
                            data-bs-toggle="pill" data-bs-target="#{{ $pane }}" role="tab" aria-controls="{{ $pane }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">@lang($label)</button>
                </li>
            @endforeach
        </ul>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="pane-purchases" role="tabpanel" aria-labelledby="pane-purchases-tab">
                    <div class="table-responsive">@include('admin.users.statement_tabs.purchases')</div>
                </div>
                <div class="tab-pane fade" id="pane-payments" role="tabpanel" aria-labelledby="pane-payments-tab">
                    <div class="table-responsive">@include('admin.users.statement_tabs.payments')</div>
                </div>
                <div class="tab-pane fade" id="pane-duepayments" role="tabpanel" aria-labelledby="pane-duepayments-tab">
                    <div class="table-responsive">@include('admin.users.statement_tabs.due_payments')</div>
                </div>
                <div class="tab-pane fade" id="pane-returns" role="tabpanel" aria-labelledby="pane-returns-tab">
                    <div class="table-responsive">
                        @include('admin.partials.statement_returns', [
                            'amountColumn' => 'amount', 'returnRoute' => 'admin.purchasereturn.show',
                            'refundHeading' => 'Refunds received from supplier',
                        ])
                    </div>
                </div>
                <div class="tab-pane fade" id="pane-transactions" role="tabpanel" aria-labelledby="pane-transactions-tab">
                    <div class="table-responsive">@include('admin.partials.statement_transactions')</div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.accounts.settlements.history', ['userId' => $supplier->id, 'party' => 'supplier'])

    @if ($sheet['balance'] > 0.004 && adminCan('admin.supplierduepayment.store'))
        @include('admin.partials.statement_due_modal', ['side' => 'supplier', 'party' => $supplier, 'due' => $sheet['balance']])
    @endif
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.suppliers.all') }}" />
    @if (adminCan('admin.suppliers.detail'))
        <a href="{{ route('admin.suppliers.detail', $supplier->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-person"></i> @lang('Profile')
        </a>
    @endif
    @if (adminCan('admin.reports.supplierledger'))
        <a href="{{ route('admin.reports.supplierledger', ['party' => $supplier->id]) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-printer"></i> @lang('Statement (Print / Excel)')
        </a>
    @endif
    @if (adminCan('admin.suppliersettlement.create'))
        <a href="{{ route('admin.suppliersettlement.create', ['user_id' => $supplier->id]) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-left-right"></i> @lang('Settlement')
        </a>
    @endif
    @if ($sheet['balance'] > 0.004 && adminCan('admin.supplierduepayment.store'))
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#duePaymentModal">
            <i class="bi bi-cash-coin"></i> @lang('Pay Due')
        </button>
    @endif
@endpush
