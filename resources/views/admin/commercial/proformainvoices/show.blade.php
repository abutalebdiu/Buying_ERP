@extends('admin.layouts.app', ['title' => 'Proforma Invoice Details'])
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
                        <h5 class="erp-title">@lang('Proforma Invoice Details')</h5>
                        <div class="erp-sub">#{{ $proformainvoice->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.proformainvoice.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Proforma Invoices')</a>
                    @if (adminCan('admin.proformainvoice.edit') && ! $proformainvoice->record_locked)
                        <a href="{{ route('admin.proformainvoice.edit', $proformainvoice->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.proformainvoice.destroy') && ! $proformainvoice->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.proformainvoice.destroy', $proformainvoice->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($proformainvoice->buyer)->code, optional($proformainvoice->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $proformainvoice->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('PI Date')</dt>
                        <dd>{{ optional($proformainvoice->pi_date)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid Until')</dt>
                        <dd>{{ optional($proformainvoice->valid_until)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $proformainvoice->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($proformainvoice->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('PI Total')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($proformainvoice->total, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Incoterm')</dt>
                        <dd>{{ collect([optional($proformainvoice->incoterm)->code, optional($proformainvoice->incoterm)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Payment Term')</dt>
                        <dd>{{ collect([optional($proformainvoice->paymentTerm)->code, optional($proformainvoice->paymentTerm)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($proformainvoice->remarks)) !!}</dd>
                    </div>
                    @isset($proformainvoice->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($proformainvoice->status) }}">{{ $proformainvoice->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($proformainvoice->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($proformainvoice, 'entryuser')) @lang('by') {{ optional($proformainvoice->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($proformainvoice->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($proformainvoice, 'edituser') && $proformainvoice->edit_id) @lang('by') {{ optional($proformainvoice->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.commercial.partials.pi-summary', ['item' => $proformainvoice])
    </div>
@endsection
