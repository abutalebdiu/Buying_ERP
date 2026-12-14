@extends('admin.layouts.app', ['title' => 'Currency Details'])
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
                        <h5 class="erp-title">@lang('Currency Details')</h5>
                        <div class="erp-sub">#{{ $currency->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.currency.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Currencies')</a>
                    @if (adminCan('admin.currency.edit'))
                        <a href="{{ route('admin.currency.edit', $currency->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.currency.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.currency.destroy', $currency->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Code')</dt>
                        <dd>{{ $currency->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $currency->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Symbol')</dt>
                        <dd>{{ $currency->symbol }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Decimals')</dt>
                        <dd>{{ $currency->decimals }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Is Base')</dt>
                        <dd>{{ $currency->is_base ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Sort')</dt>
                        <dd>{{ $currency->sort }}</dd>
                    </div>
                    @isset($currency->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($currency->status) }}">{{ $currency->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($currency->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($currency, 'entryuser')) @lang('by') {{ optional($currency->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($currency->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($currency, 'edituser') && $currency->edit_id) @lang('by') {{ optional($currency->edituser)->name }} @endif</span>
            </div>
        </div>
    </div>
@endsection
