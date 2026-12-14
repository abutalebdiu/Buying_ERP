@extends('admin.layouts.app', ['title' => 'General Ledger'])
@section('panel')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0">@lang('General Ledger')</h5>
        @if ($report)
            <a href="javascript:void(0)" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                data-bs-target="#printModal"><i class="fa fa-print"></i> @lang('Report Print')</a>
        @endif
    </div>

    @php [$start, $end] = explode('to', $range_date); @endphp

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.reports.generalledger') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label mb-1 small" for="ledgerAccount">@lang('Account')</label>
                    <select name="account" id="ledgerAccount" class="form-select form-select-sm" required>
                        <option value="">@lang('Choose an account')</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((int) request('account') === $account->id)>
                                {{ str_repeat('— ', $account->depth) }}{{ $account->code }} {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1 small" for="ledgerFrom">@lang('Start Date')</label>
                    <input type="date" name="start_date" id="ledgerFrom" class="form-control form-control-sm" value="{{ $start }}" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1 small" for="ledgerTo">@lang('End Date')</label>
                    <input type="date" name="end_date" id="ledgerTo" class="form-control form-control-sm" value="{{ $end }}" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> @lang('Show')</button>
                </div>
            </form>
        </div>
    </div>

    @if ($report)
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">{{ $report['account']->code }} {{ $report['account']->name }}
                    <small class="text-muted">({{ __($report['account']->type) }},
                        {{ $report['account']->debitNormal() ? __('debit balance') : __('credit balance') }})</small></h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    @include('report.generalledger.table', ['linked' => true])
                </div>
            </div>
        </div>

        @include('report.layouts.print', ['url' => 'admin.reports.generalledger'])
    @else
        <p class="text-muted">@lang('Choose an account to see its entries. You can also click an account on the Trial Balance, Balance Sheet, Income Statement or Cash Flow.')</p>
    @endif
@endsection

@push('style')
    <style>
        .gl .num { text-align: right; white-space: nowrap; }
        .gl tfoot th { background: rgba(127, 127, 127, .14); }
    </style>
@endpush
