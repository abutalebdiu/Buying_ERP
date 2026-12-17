@extends('admin.layouts.app', ['title' => 'Documents to Bank Details'])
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
                        <h5 class="erp-title">@lang('Documents to Bank Details')</h5>
                        <div class="erp-sub">#{{ $lcdocumentsubmission->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.lcdocumentsubmission.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Documents to Bank')</a>
                    @if (adminCan('admin.lcdocumentsubmission.edit') && ! $lcdocumentsubmission->record_locked)
                        <a href="{{ route('admin.lcdocumentsubmission.edit', $lcdocumentsubmission->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.lcdocumentsubmission.destroy') && ! $lcdocumentsubmission->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.lcdocumentsubmission.destroy', $lcdocumentsubmission->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('LC')</dt>
                        <dd>{{ $lcdocumentsubmission->lc?->lc_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Commercial Invoice')</dt>
                        <dd>{{ $lcdocumentsubmission->commercialInvoice?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Negotiating Bank Account')</dt>
                        <dd>{{ optional($lcdocumentsubmission->account)->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Submitted On')</dt>
                        <dd>{{ optional($lcdocumentsubmission->submitted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bank Bill No. (FDBC)')</dt>
                        <dd>{{ $lcdocumentsubmission->bill_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Bill Amount')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($lcdocumentsubmission->amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Accepted On')</dt>
                        <dd>{{ optional($lcdocumentsubmission->accepted_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Maturity Date')</dt>
                        <dd>{{ optional($lcdocumentsubmission->maturity_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($lcdocumentsubmission->remarks)) !!}</dd>
                    </div>
                    @isset($lcdocumentsubmission->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($lcdocumentsubmission->status) }}">{{ $lcdocumentsubmission->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($lcdocumentsubmission->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($lcdocumentsubmission, 'entryuser')) @lang('by') {{ optional($lcdocumentsubmission->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($lcdocumentsubmission->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($lcdocumentsubmission, 'edituser') && $lcdocumentsubmission->edit_id) @lang('by') {{ optional($lcdocumentsubmission->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.lc.partials.submission-summary', ['item' => $lcdocumentsubmission])
        @include('admin.partials.erp-related', [
            'title' => 'Discrepancies',
            'route' => 'discrepancy',
            'rows' => $related['discrepancies'] ?? collect(),
            'addQuery' => ['lc_document_submission_id' => $lcdocumentsubmission->id],
            'locked' => (bool) (method_exists($lcdocumentsubmission, 'childLocked') ? $lcdocumentsubmission->childLocked('discrepancies') : $lcdocumentsubmission->children_locked),
            'addable' => ! method_exists($lcdocumentsubmission, 'childAddable') || $lcdocumentsubmission->childAddable('discrepancies'),
            'columns' => [
                'Discrepancy' => fn ($r) => __(\App\Support\Lc::DISCREPANCY_KINDS[$r->kind ?? ''] ?? (string) $r->kind),
                'Found by System' => fn ($r) => $r->is_auto ? __('Yes') : __('No'),
                'Details' => fn ($r) => \Illuminate\Support\Str::limit($r->description, 80),
                'Discrepancy Fee' => fn ($r) => \App\Lib\ErpFormat::number($r->fee, 4, 2),
                'Settled On' => fn ($r) => optional($r->resolved_on)->format('d M Y'),
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'lcdocumentsubmission', 'record' => $lcdocumentsubmission])
@endsection
