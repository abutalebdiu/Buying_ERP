@extends('admin.layouts.app', ['title' => 'Cheque Register'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@push('breadcrumb-plugins')
    <a href="{{ route('admin.transactionhistory.index') }}" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-journal-text"></i> @lang('Cash Book')
    </a>
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    <div class="alert alert-light border d-flex gap-2">
        <i class="bi bi-info-circle"></i>
        <div>
            @lang('A cheque is recorded on the money form that took the payment — it is not entered here. The payment is on the books from the day it was recorded; what this register shows is whether the bank has dealt with the cheque yet.')
        </div>
    </div>

    @if ($summary['awaiting_reversal'])
        <div class="alert alert-danger d-flex flex-wrap gap-2 align-items-center">
            <i class="bi bi-exclamation-octagon"></i>
            <span>
                {{ $summary['awaiting_reversal'] }}
                @lang('bounced cheque(s) still have their payment on the books. Remove the payment on its own screen, then mark it settled here.')
            </span>
            <a href="{{ route('admin.cheque.index', ['awaiting_reversal' => 1]) }}"
               class="btn btn-sm btn-danger ms-auto">@lang('Show them')</a>
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([
            ['Incoming, not yet cleared', $summary['incoming_open'], 'primary', ['direction' => 'in', 'open_only' => 1]],
            ['Our cheques, not yet cleared', $summary['outgoing_open'], 'secondary', ['direction' => 'out', 'open_only' => 1]],
            ['Bounced', $summary['bounced'], 'danger', ['status' => 'Bounced']],
        ] as [$label, $figure, $tone, $filter])
            <div class="col-12 col-md-4">
                <a href="{{ route('admin.cheque.index', $filter) }}" class="text-decoration-none">
                    <div class="card border-{{ $tone }} h-100">
                        <div class="card-body py-2">
                            <div class="text-muted small">{{ __($label) }}</div>
                            <div class="fs-5 fw-semibold">{{ $money($figure['amount']) }}</div>
                            <small class="text-muted">{{ $figure['count'] }} @lang('cheque(s)')</small>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Cheque Register')</h5></div></div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.cheque.index')" id="chequeTable" exports date-range
                          placeholder="Cheque no, bank or note">
                <div class="col">
                    <select name="status" class="form-control" aria-label="@lang('Status')">
                        <option value="">@lang('Any status')</option>
                        @foreach (\App\Models\Account\Cheque::STATUSES as $option)
                            <option value="{{ $option }}" @selected(request('status') === $option)>{{ __($option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="direction" class="form-control" aria-label="@lang('In or out')">
                        <option value="">@lang('In and out')</option>
                        <option value="in" @selected(request('direction') === 'in')>@lang('Received')</option>
                        <option value="out" @selected(request('direction') === 'out')>@lang('Issued')</option>
                    </select>
                </div>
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
            </x-ajax-table>

            <div class="text-end fw-semibold">
                @lang('Total matching this filter'): {{ $money($totalAmount) }}
            </div>
        </div>
    </div>
    </div>
@endsection
