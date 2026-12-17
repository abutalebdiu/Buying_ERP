@extends('admin.layouts.app', ['title' => 'Credit / Debit Note Details'])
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
                        <h5 class="erp-title">@lang('Credit / Debit Note Details')</h5>
                        <div class="erp-sub">#{{ $creditdebitnote->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.creditdebitnote.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Credit & Debit Notes')</a>
                    @if (adminCan('admin.creditdebitnote.edit') && ! $creditdebitnote->record_locked)
                        <a href="{{ route('admin.creditdebitnote.edit', $creditdebitnote->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.creditdebitnote.destroy') && ! $creditdebitnote->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.creditdebitnote.destroy', $creditdebitnote->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Note')</dt>
                        <dd>{{ __(\App\Support\Income::NOTE_TYPES[$creditdebitnote->note_type ?? ''] ?? (string) $creditdebitnote->note_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('To Party')</dt>
                        <dd>{{ collect([optional($creditdebitnote->party)->code, optional($creditdebitnote->party)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Issue Date')</dt>
                        <dd>{{ optional($creditdebitnote->issued_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer Claim')</dt>
                        <dd>{{ optional($creditdebitnote->buyerClaim)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commission Invoice')</dt>
                        <dd>{{ optional($creditdebitnote->commissionInvoice)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory Payable')</dt>
                        <dd>{{ optional($creditdebitnote->factoryPayable)->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Currency (blank: from the record)')</dt>
                        <dd>{{ $creditdebitnote->currency?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Rate to BDT')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($creditdebitnote->exchange_rate, 6, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($creditdebitnote->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Reason')</dt>
                        <dd>{!! nl2br(e($creditdebitnote->reason)) !!}</dd>
                    </div>
                    @isset($creditdebitnote->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($creditdebitnote->status) }}">{{ $creditdebitnote->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($creditdebitnote->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($creditdebitnote, 'entryuser')) @lang('by') {{ optional($creditdebitnote->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($creditdebitnote->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($creditdebitnote, 'edituser') && $creditdebitnote->edit_id) @lang('by') {{ optional($creditdebitnote->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
