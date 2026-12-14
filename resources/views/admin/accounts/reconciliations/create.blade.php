@extends('admin.layouts.app', ['title' => 'Reconcile a Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@push('breadcrumb-plugins')
    <a href="{{ route('admin.reconciliation.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> @lang('Back')
    </a>
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @include('admin.orders.documents.errors')

    <div class="row justify-content-center">
        <div class="col-12 col-lg-7">
            <form action="{{ route('admin.reconciliation.store') }}" method="POST">
                @csrf
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-list-check"></i></span><div><h5 class="erp-title">@lang('Reconcile a Statement')</h5></div></div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">
                            @lang('Take the closing balance from your bank statement and the date it was printed. The next screen lists the entries up to that date for you to tick off.')
                        </p>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="account_id">@lang('Account') <span class="text-danger">*</span></label>
                                <select name="account_id" id="account_id" class="form-select" required>
                                    <option value="">@lang('Select account')</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}"
                                            @selected((string) old('account_id', $accountId) === (string) $account->id)>
                                            {{ $account->title }}
                                            @if ($agreed = $lastAgreed[$account->id] ?? null)
                                                — @lang('agreed to') {{ \Carbon\Carbon::parse($agreed['date'])->format('d M Y') }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="statement_date">@lang('Statement date') <span class="text-danger">*</span></label>
                                <input type="date" name="statement_date" id="statement_date" class="form-control"
                                       value="{{ old('statement_date', date('Y-m-d')) }}" required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="statement_balance">
                                    @lang('Closing balance on the statement') <span class="text-danger">*</span>
                                </label>
                                <input type="number" step="0.01" name="statement_balance" id="statement_balance"
                                       class="form-control text-end" value="{{ old('statement_balance') }}" required>
                                <div class="form-text">@lang('Exactly as the bank printed it. A negative figure is allowed.')</div>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="note">@lang('Note')</label>
                                <input type="text" name="note" id="note" class="form-control" maxlength="500"
                                       value="{{ old('note') }}" placeholder="@lang('November statement')">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-right"></i> @lang('Open the worksheet')
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection
