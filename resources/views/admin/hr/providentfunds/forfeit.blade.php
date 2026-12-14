@extends('admin.layouts.app', ['title' => 'Forfeit Company Share'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @include('admin.orders.documents.errors')

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-arrow-counterclockwise"></i></span><div><h5 class="erp-title">@lang('Forfeit Company Share') — {{ $employee->name }}</h5></div></div>
                </div>
                <div class="card-body">
                    <div class="alert alert-{{ $vested ? 'success' : 'warning' }}">
                        <i class="bi bi-{{ $vested ? 'check-circle' : 'exclamation-triangle' }}"></i>
                        {{ $employee->name }} @lang('has served') <strong>{{ $months }}</strong> @lang('months').
                        @if ($vesting)
                            @lang('The company share vests after') <strong>{{ $vesting }}</strong> @lang('months'),
                            @if ($vested)
                                @lang('so it is already theirs. Forfeiting it now would be unusual.')
                            @else
                                @lang('so it is not theirs yet.')
                            @endif
                        @else
                            @lang('No vesting period is set, so the company share is theirs from the start.')
                        @endif
                    </div>

                    <table class="table table-sm table-bordered">
                        <tr><th>@lang('Member share')</th><td class="text-end">{{ $money($balances['employee']) }}</td></tr>
                        <tr><th>@lang('Company share')</th><td class="text-end">{{ $money($balances['employer']) }}</td></tr>
                        <tr><th>@lang('Total in the fund')</th><td class="text-end"><strong>{{ $money($balances['total']) }}</strong></td></tr>
                    </table>

                    <form method="POST" action="{{ route('admin.providentfund.forfeit') }}">
                        @csrf
                        <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="amount">@lang('Amount to forfeit') <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" max="{{ $balances['employer'] }}"
                                       name="amount" id="amount" class="form-control" required
                                       value="{{ old('amount', $balances['employer']) }}">
                                <small class="text-muted">@lang('Never more than the company share.')</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="date">@lang('Date') <span class="text-danger">*</span></label>
                                <input type="date" name="date" id="date" class="form-control" required
                                       value="{{ old('date', date('Y-m-d')) }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="note">@lang('Why')</label>
                                <input type="text" name="note" id="note" class="form-control" maxlength="500"
                                       value="{{ old('note') }}" placeholder="@lang('Left before the company share vested')">
                            </div>
                        </div>

                        <div class="alert alert-light border mt-3">
                            <i class="bi bi-info-circle"></i>
                            @lang('No money moves. The fund owes this much less, and the payroll cost that put it there is given back —')
                            <code>Dr 2170 / Cr 6130</code>.
                        </div>

                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.providentfund.statement', $employee->id) }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
                            <button type="submit" class="btn btn-danger" @disabled($balances['employer'] <= 0)>
                                <i class="bi bi-arrow-counterclockwise"></i> @lang('Forfeit')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
