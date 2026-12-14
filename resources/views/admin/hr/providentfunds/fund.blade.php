@extends('admin.layouts.app', ['title' => 'Provident Fund Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $gap   = round($fund['totals']['closing'] - $fund['liability'], 2);
    @endphp

    @include('admin.orders.documents.errors')

    @if (abs($gap) > 0.004)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            @lang('The fund holds') <strong>{{ $money($fund['totals']['closing']) }}</strong>
            @lang('but the books owe') <strong>{{ $money($fund['liability']) }}</strong> —
            @lang('a difference of') <strong>{{ $money(abs($gap)) }}</strong>.
            @if (adminCan('admin.providentfund.reconciliation'))
                <a href="{{ route('admin.providentfund.reconciliation', ['to' => $to]) }}">@lang('See which member')</a>
            @endif
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([
            ['Member Share', $fund['totals']['employee'], 'primary', 'bi-person'],
            ['Company Share', $fund['totals']['employer'], 'info', 'bi-building'],
            ['Fund Total', $fund['totals']['closing'], 'success', 'bi-piggy-bank'],
            ['Owed In The Books', $fund['liability'], abs($gap) < 0.005 ? 'success' : 'warning', 'bi-journal-text'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0 border-start border-3 border-{{ $tone }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-5 fw-bold text-{{ $tone }}">{{ $money($value) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-piggy-bank"></i></span><div><h5 class="erp-title">@lang('Provident Fund')</h5></div></div>
        </div>
        <div class="card-body">
            @include('admin.hr.providentfunds.inc.report_bar')
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include($table)
            </div>
            <small class="text-muted">
                @lang('Each side earns profit on its own balance, so a member can always be told how much of the fund is their money and how much the company put in.')
                @if ($vesting)
                    @lang('The company share vests after') {{ $vesting }}
                    @lang('months of service; before that it can be forfeited by hand when somebody leaves.')
                @else
                    @lang('No vesting period is set, so the company share belongs to the member from the start.')
                @endif
            </small>
        </div>
    </div>
    </div>
@endsection

@include('admin.hr.providentfunds.inc.report_style')
