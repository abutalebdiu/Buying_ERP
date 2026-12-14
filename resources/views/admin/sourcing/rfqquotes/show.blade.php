@extends('admin.layouts.app', ['title' => 'RFQ Quote Details'])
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
                        <h5 class="erp-title">@lang('RFQ Quote Details')</h5>
                        <div class="erp-sub">#{{ $rfqquote->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.rfqquote.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('RFQ Quotes')</a>
                    @if (adminCan('admin.rfqquote.edit'))
                        <a href="{{ route('admin.rfqquote.edit', $rfqquote->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.rfqquote.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.rfqquote.destroy', $rfqquote->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('RFQ')</dt>
                        <dd>{{ optional($rfqquote->rfq)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($rfqquote->factory)->code, optional($rfqquote->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Price / pc')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($rfqquote->price, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency')</dt>
                        <dd>{{ $rfqquote->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Exchange Rate')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($rfqquote->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Lead Time (days)')</dt>
                        <dd>{{ $rfqquote->lead_days }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Valid Until')</dt>
                        <dd>{{ optional($rfqquote->valid_until)->format('d M Y') }}</dd>
                    </div>
                    @isset($rfqquote->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($rfqquote->status) }}">{{ $rfqquote->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($rfqquote->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($rfqquote, 'entryuser')) @lang('by') {{ optional($rfqquote->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($rfqquote->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($rfqquote, 'edituser') && $rfqquote->edit_id) @lang('by') {{ optional($rfqquote->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
