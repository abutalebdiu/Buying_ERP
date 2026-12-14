@extends('admin.layouts.app', ['title' => 'Exchange Rate Details'])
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
                        <h5 class="erp-title">@lang('Exchange Rate Details')</h5>
                        <div class="erp-sub">#{{ $exchangerate->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.exchangerate.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Exchange Rates')</a>
                    @if (adminCan('admin.exchangerate.edit'))
                        <a href="{{ route('admin.exchangerate.edit', $exchangerate->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.exchangerate.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.exchangerate.destroy', $exchangerate->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ collect([optional($exchangerate->currency)->code, optional($exchangerate->currency)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate Date')</dt>
                        <dd>{{ optional($exchangerate->rate_date)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exchangerate->rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buy Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exchangerate->buy_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sell Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($exchangerate->sell_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Source')</dt>
                        <dd>{{ $exchangerate->source }}</dd>
                    </div>
                    @isset($exchangerate->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($exchangerate->status) }}">{{ $exchangerate->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($exchangerate->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($exchangerate, 'entryuser')) @lang('by') {{ optional($exchangerate->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($exchangerate->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($exchangerate, 'edituser') && $exchangerate->edit_id) @lang('by') {{ optional($exchangerate->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
