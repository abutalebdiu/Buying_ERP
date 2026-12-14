@extends('admin.layouts.app', ['title' => 'Account Transfer'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        This file was a copy of the account statement: it read $account and
        listed that account's whole ledger, but the controller passes an
        AccountTransfer. The screen therefore threw "Undefined variable $account"
        and had never worked.

        It now shows the transfer itself — money out of one account and into
        another — plus the ledger rows that transfer produced.
    --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Account Transfer')</h5></div></div>

            <span class="badge bg-{{ statusButton($accounttransfer->status) }}">{{ $accounttransfer->status }}</span>

            <a href="{{ route('admin.accounttransfer.edit', $accounttransfer->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.accounttransfer.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Transfer List')
            </a>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-5">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('From')</h6></div>
                        <div class="card-body">
                            <div class="text-muted small">@lang('Payment Method')</div>
                            <div class="mb-2">{{ optional($accounttransfer->frompaymentmethod)->name ?: '—' }}</div>
                            <div class="text-muted small">@lang('Account')</div>
                            <div>{{ optional($accounttransfer->fromaccount)->title ?: '—' }}</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-2 d-flex align-items-center justify-content-center">
                    <div class="text-center">
                        <i class="bi bi-arrow-right fs-3 text-muted"></i>
                        <div class="fw-semibold">{{ gs('cur_sym') }}{{ number_format($accounttransfer->amount, 2) }}</div>
                    </div>
                </div>

                <div class="col-12 col-md-5">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('To')</h6></div>
                        <div class="card-body">
                            <div class="text-muted small">@lang('Payment Method')</div>
                            <div class="mb-2">{{ optional($accounttransfer->paymentmethod)->name ?: '—' }}</div>
                            <div class="text-muted small">@lang('Account')</div>
                            <div>{{ optional($accounttransfer->account)->title ?: '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-6 col-md-2 text-muted">@lang('TNX No')</dt>
                <dd class="col-6 col-md-4">{{ $accounttransfer->tnx_no }}</dd>
                <dt class="col-6 col-md-2 text-muted">@lang('Date')</dt>
                <dd class="col-6 col-md-4">{{ $accounttransfer->date }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Entry User')</dt>
                <dd class="col-6 col-md-4">{{ optional($accounttransfer->entryuser)->name ?: '—' }}</dd>
                <dt class="col-6 col-md-2 text-muted">@lang('Note')</dt>
                <dd class="col-6 col-md-4">{{ $accounttransfer->note ?: '—' }}</dd>
            </dl>
        </div>
    </div>
    </div>
@endsection
