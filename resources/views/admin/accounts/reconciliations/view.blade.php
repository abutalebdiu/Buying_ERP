@extends('admin.layouts.app', ['title' => 'Bank Reconciliation'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@push('breadcrumb-plugins')
    <a href="{{ route('admin.reconciliation.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle"></i> @lang('Reconcile a statement')
    </a>
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    <div class="alert alert-light border d-flex gap-2">
        <i class="bi bi-info-circle"></i>
        <div>
            @lang('Tick off the entries your bank statement shows. What is left over is what the bank has not dealt with yet — uncleared cheques, mostly. Closing a reconciliation freezes those entries so nobody can change what you agreed.')
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($accounts as $account)
            @php $agreed = $lastAgreed[$account->id] ?? null; @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card h-100 border-{{ $agreed && $agreed['closed'] ? 'success' : 'warning' }}">
                    <div class="card-body py-2">
                        <div class="fw-semibold">{{ $account->title }}</div>
                        <div class="small text-muted">
                            @if ($agreed && $agreed['closed'])
                                @lang('Agreed up to') {{ \Carbon\Carbon::parse($agreed['date'])->format('d M Y') }}
                                ({{ $agreed['days'] }} @lang('days ago'))
                            @elseif ($agreed)
                                @lang('A statement of') {{ \Carbon\Carbon::parse($agreed['date'])->format('d M Y') }}
                                @lang('is still open')
                            @else
                                @lang('Never reconciled')
                            @endif
                        </div>
                        <a href="{{ route('admin.reconciliation.create', ['account_id' => $account->id]) }}"
                           class="btn btn-sm btn-outline-primary mt-2">
                            <i class="bi bi-list-check"></i> @lang('Reconcile')
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-bank"></i></span><div><h5 class="erp-title">@lang('Bank Reconciliation')</h5></div></div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.reconciliation.index')" id="reconciliationTable" exports date-range
                          placeholder="Account or note">
                <div class="col">
                    <select name="account_id" class="form-control" aria-label="@lang('Account')">
                        <option value="">@lang('Any account')</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) request('account_id') === (string) $account->id)>
                                {{ $account->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="state" class="form-control" aria-label="@lang('Status')">
                        <option value="">@lang('Open and agreed')</option>
                        <option value="open" @selected(request('state') === 'open')>@lang('Still open')</option>
                        <option value="closed" @selected(request('state') === 'closed')>@lang('Agreed')</option>
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
