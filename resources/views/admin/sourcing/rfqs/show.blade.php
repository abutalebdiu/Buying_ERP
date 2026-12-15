@extends('admin.layouts.app', ['title' => 'RFQ Details'])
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
                        <h5 class="erp-title">@lang('RFQ Details')</h5>
                        <div class="erp-sub">#{{ $rfq->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.rfq.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('RFQs')</a>
                    @if (adminCan('admin.rfq.edit'))
                        <a href="{{ route('admin.rfq.edit', $rfq->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.rfq.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.rfq.destroy', $rfq->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('RFQ No.')</dt>
                        <dd>{{ $rfq->code }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Style')</dt>
                        <dd>{{ optional($rfq->style)->style_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Order')</dt>
                        <dd>{{ $rfq->order?->oid }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Qty')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($rfq->qty, 3, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Quotes Due On')</dt>
                        <dd>{{ optional($rfq->due_on)->format('d M Y') }}</dd>
                    </div>
                    @isset($rfq->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($rfq->status) }}">{{ $rfq->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($rfq->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($rfq, 'entryuser')) @lang('by') {{ optional($rfq->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($rfq->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($rfq, 'edituser') && $rfq->edit_id) @lang('by') {{ optional($rfq->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.sourcing.partials.rfq-compare', ['item' => $rfq])
        @include('admin.partials.erp-related', [
            'title' => 'RFQ Quotes',
            'route' => 'rfqquote',
            'rows' => $related['rfq_quotes'] ?? collect(),
            'addQuery' => ['rfq_id' => $rfq->id],
            'locked' => (bool) $rfq->children_locked,
            'columns' => [
                'Factory' => fn ($r) => collect([optional($r->factory)->code, optional($r->factory)->company_name])->filter()->implode(' - '),
                'Price / pc' => fn ($r) => \App\Lib\ErpFormat::number($r->price, 4, 2),
                'Currency' => fn ($r) => $r->currency?->code,
                'Price in BDT' => fn ($r) => \App\Lib\ErpFormat::number($r->base_amount, 2, 2),
                'Lead Time (days)' => fn ($r) => $r->lead_days,
                'Valid Until' => fn ($r) => optional($r->valid_until)->format('d M Y'),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Comparative Statements',
            'route' => 'comparativestatement',
            'rows' => $related['comparative_statements'] ?? collect(),
            'addQuery' => ['rfq_id' => $rfq->id],
            'locked' => (bool) $rfq->children_locked,
            'columns' => [
                'Chosen Quote' => fn ($r) => $r->choice_label,
                'Approved On' => fn ($r) => ($r->approved_at ? \Carbon\Carbon::parse($r->approved_at)->format('d M Y') : __('Waiting for approval')),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'rfq', 'record' => $rfq])
@endsection
