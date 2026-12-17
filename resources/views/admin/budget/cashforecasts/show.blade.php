@extends('admin.layouts.app', ['title' => 'Cash Forecast Details'])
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
                        <h5 class="erp-title">@lang('Cash Forecast Details')</h5>
                        <div class="erp-sub">#{{ $cashforecast->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.cashforecast.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Cash Forecasts')</a>
                    @if (adminCan('admin.cashforecast.edit') && ! $cashforecast->record_locked)
                        <a href="{{ route('admin.cashforecast.edit', $cashforecast->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.cashforecast.destroy') && ! $cashforecast->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.cashforecast.destroy', $cashforecast->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expected On')</dt>
                        <dd>{{ optional($cashforecast->forecast_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Account (optional)')</dt>
                        <dd>{{ optional($cashforecast->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('In or Out')</dt>
                        <dd>{{ __(\App\Support\Treasury::DIRECTIONS[$cashforecast->direction ?? ''] ?? $cashforecast->direction) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('What It Is')</dt>
                        <dd>{{ $cashforecast->description }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($cashforecast->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ collect([optional($cashforecast->currency)->code, optional($cashforecast->currency)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($cashforecast->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Probability (%)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($cashforecast->probability, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Settled On (blank: still expected)')</dt>
                        <dd>{{ optional($cashforecast->settled_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($cashforecast->remarks)) !!}</dd>
                    </div>
                    @isset($cashforecast->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($cashforecast->status) }}">{{ $cashforecast->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($cashforecast->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($cashforecast, 'entryuser')) @lang('by') {{ optional($cashforecast->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($cashforecast->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($cashforecast, 'edituser') && $cashforecast->edit_id) @lang('by') {{ optional($cashforecast->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
