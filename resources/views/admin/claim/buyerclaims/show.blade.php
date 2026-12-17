@extends('admin.layouts.app', ['title' => 'Buyer Claim Details'])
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
                        <h5 class="erp-title">@lang('Buyer Claim Details')</h5>
                        <div class="erp-sub">#{{ $buyerclaim->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.buyerclaim.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Buyer Claims')</a>
                    @if (adminCan('admin.buyerclaim.edit') && ! $buyerclaim->record_locked)
                        <a href="{{ route('admin.buyerclaim.edit', $buyerclaim->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.buyerclaim.destroy') && ! $buyerclaim->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.buyerclaim.destroy', $buyerclaim->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($buyerclaim->buyer)->code, optional($buyerclaim->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $buyerclaim->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Shipment')</dt>
                        <dd>{{ $buyerclaim->shipment?->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Claim For')</dt>
                        <dd>{{ __(\App\Support\Income::CLAIM_TYPES[$buyerclaim->claim_type ?? ''] ?? (string) $buyerclaim->claim_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Claim Date')</dt>
                        <dd>{{ optional($buyerclaim->claimed_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Claimed')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($buyerclaim->claimed_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Agreed')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($buyerclaim->agreed_amount, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory Bears')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($buyerclaim->factory_share, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('We Bear')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($buyerclaim->own_share, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Settled By')</dt>
                        <dd>{{ __(\App\Support\Income::SETTLE_METHODS[$buyerclaim->settle_method ?? ''] ?? (string) $buyerclaim->settle_method) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Stage')</dt>
                        <dd>{{ __(\App\Support\Income::CLAIM_STAGES[$buyerclaim->stage ?? ''] ?? (string) $buyerclaim->stage) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Settled On')</dt>
                        <dd>{{ optional($buyerclaim->settled_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('What the Buyer Says')</dt>
                        <dd>{!! nl2br(e($buyerclaim->description)) !!}</dd>
                    </div>
                    @isset($buyerclaim->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($buyerclaim->status) }}">{{ $buyerclaim->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($buyerclaim->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyerclaim, 'entryuser')) @lang('by') {{ optional($buyerclaim->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($buyerclaim->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($buyerclaim, 'edituser') && $buyerclaim->edit_id) @lang('by') {{ optional($buyerclaim->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.claim.partials.claim-summary', ['item' => $buyerclaim])
        @include('admin.partials.erp-related', [
            'title' => 'Claim Lines',
            'route' => 'claimline',
            'rows' => $related['claim_lines'] ?? collect(),
            'addQuery' => ['buyer_claim_id' => $buyerclaim->id],
            'locked' => (bool) (method_exists($buyerclaim, 'childLocked') ? $buyerclaim->childLocked('claim_lines') : $buyerclaim->children_locked),
            'addable' => ! method_exists($buyerclaim, 'childAddable') || $buyerclaim->childAddable('claim_lines'),
            'columns' => [
                'Order Line' => fn ($r) => \App\Support\Sourcing::lineLabel($r->order_detail_id, false),
                'Defect' => fn ($r) => collect([optional($r->defectCode)->code, optional($r->defectCode)->name])->filter()->implode(' - '),
                'Pcs' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Remarks' => fn ($r) => $r->remarks,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Recoveries from Factory',
            'route' => 'factoryrecovery',
            'rows' => $related['factory_recoveries'] ?? collect(),
            'addQuery' => ['buyer_claim_id' => $buyerclaim->id],
            'locked' => (bool) (method_exists($buyerclaim, 'childLocked') ? $buyerclaim->childLocked('factory_recoveries') : $buyerclaim->children_locked),
            'addable' => ! method_exists($buyerclaim, 'childAddable') || $buyerclaim->childAddable('factory_recoveries'),
            'columns' => [
                'Factory' => fn ($r) => collect([optional($r->factory)->code, optional($r->factory)->company_name])->filter()->implode(' - '),
                'How' => fn ($r) => __(\App\Support\Income::RECOVERY_METHODS[$r->method ?? ''] ?? (string) $r->method),
                'Recovered On' => fn ($r) => optional($r->recovered_on)->format('d M Y'),
                'Recovered' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Credit & Debit Notes',
            'route' => 'creditdebitnote',
            'rows' => $related['credit_debit_notes'] ?? collect(),
            'addQuery' => ['buyer_claim_id' => $buyerclaim->id],
            'locked' => (bool) (method_exists($buyerclaim, 'childLocked') ? $buyerclaim->childLocked('credit_debit_notes') : $buyerclaim->children_locked),
            'addable' => ! method_exists($buyerclaim, 'childAddable') || $buyerclaim->childAddable('credit_debit_notes'),
            'columns' => [
                'Note No.' => fn ($r) => $r->code,
                'Note' => fn ($r) => __(\App\Support\Income::NOTE_TYPES[$r->note_type ?? ''] ?? (string) $r->note_type),
                'To Party' => fn ($r) => collect([optional($r->party)->code, optional($r->party)->company_name])->filter()->implode(' - '),
                'Issue Date' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Against' => fn ($r) => $r->reference_label,
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'buyerclaim', 'record' => $buyerclaim])
@endsection
