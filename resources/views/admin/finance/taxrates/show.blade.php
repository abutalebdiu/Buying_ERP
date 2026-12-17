@extends('admin.layouts.app', ['title' => 'Tax Rate Details'])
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
                        <h5 class="erp-title">@lang('Tax Rate Details')</h5>
                        <div class="erp-sub">#{{ $taxrate->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.taxrate.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Tax Rates')</a>
                    @if (adminCan('admin.taxrate.edit') && ! $taxrate->record_locked)
                        <a href="{{ route('admin.taxrate.edit', $taxrate->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.taxrate.destroy') && ! $taxrate->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.taxrate.destroy', $taxrate->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Tax')</dt>
                        <dd>{{ ['vat' => 'VAT', 'ait' => 'AIT', 'tds' => 'TDS', 'vds' => 'VDS'][$taxrate->tax_type ?? ''] ?? $taxrate->tax_type }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $taxrate->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate (%)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($taxrate->rate, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('In Force From')</dt>
                        <dd>{{ optional($taxrate->effective_from)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('In Force To')</dt>
                        <dd>{{ optional($taxrate->effective_to)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ledger')</dt>
                        <dd>{{ $taxrate->ledgerAccount ? $taxrate->ledgerAccount->code.' '.$taxrate->ledgerAccount->name : '' }}</dd>
                    </div>
                    @isset($taxrate->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($taxrate->status) }}">{{ $taxrate->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($taxrate->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($taxrate, 'entryuser')) @lang('by') {{ optional($taxrate->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($taxrate->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($taxrate, 'edituser') && $taxrate->edit_id) @lang('by') {{ optional($taxrate->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
